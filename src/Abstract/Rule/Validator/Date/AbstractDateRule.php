<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\Abstract\Rule\Validator\Date;

use DateTimeImmutable;
use DateTimeInterface;
use Derafu\DataProcessor\Contract\ContextAwareInterface;
use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Support\DateInputNotation;
use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Date\Contract\NotationParserInterface;
use Derafu\Date\Exception\DateException;
use Derafu\Date\Exception\InvalidDateException;
use Derafu\Date\Exception\SkippedDateException;
use Derafu\Date\Service\DateCalculator;
use Derafu\Date\Service\DateContext;
use Derafu\Date\Service\DateParser;
use Derafu\Date\ValueObject\Day;
use Derafu\Date\ValueObject\Month;
use Derafu\Date\ValueObject\Period;

/**
 * Base of the validators of dates.
 *
 * The dates are read with a context, which has the time zone and the clock: a
 * date without a zone (`2025-03-09`) is read in the zone of the context, and
 * `today`, `tomorrow` and the other relative texts are read from its clock.
 *
 * A day of the calendar is compared as the whole day: from its first instant to
 * its last one, in the zone of the context. A date with a time is one instant.
 * So `2025-03-09 15:00` is equal to the day `2025-03-09`, after or equal to it
 * and before or equal to it, and it is neither after it nor before it.
 */
abstract class AbstractDateRule implements ValidatorRuleInterface, ContextAwareInterface
{
    /**
     * The relative parameters that are a whole day.
     *
     * @var list<string>
     */
    private const array DAYS = ['today', 'tomorrow', 'yesterday'];

    /**
     * Time zone and clock to read the dates with.
     */
    private readonly DateContext $context;

    /**
     * Reads the parameters that are relative (`today`, `+1 week`).
     */
    private readonly DateParser $parser;

    /**
     * Reads the text of a date.
     */
    private readonly NotationParserInterface $notation;

    /**
     * Gives the first and the last instant of a day, in the zone of the context.
     */
    private readonly DateCalculator $calculator;

    /**
     * @param DateContext|null $context Time zone and clock to read the dates
     * with. The default zone of PHP and the clock of the system if it is not
     * given.
     * @param NotationParserInterface|null $notation Reads the text of a date. ISO
     * 8601, the form that the databases give and the offset without the colon
     * if it is not given.
     */
    public function __construct(?DateContext $context = null, ?NotationParserInterface $notation = null)
    {
        $this->context = $context ?? new DateContext();
        $this->parser = new DateParser($this->context);
        $this->notation = $notation ?? DateInputNotation::create();
        $this->calculator = new DateCalculator($this->context);
    }

    /**
     * {@inheritDoc}
     */
    public function withContext(ProcessorContext $context): static
    {
        $dates = $context->getDateContext();
        if ($dates === null) {
            return $this;
        }

        return clone($this, [
            'context' => $dates,
            'parser' => new DateParser($dates),
            'calculator' => new DateCalculator($dates),
        ]);
    }

    /**
     * Reads the value to validate as a date.
     *
     * A string must be an absolute date in one of the notations of
     * `DateInputNotation`: ISO 8601 (`YYYY-MM-DD`, or with a time and with `Z` or
     * an offset at the end), the form that the databases give (a space instead
     * of the `T`) or an offset without the colon. The date and the time must
     * exist, also in the time zone: a time that it skips when the clocks go
     * forward is not a date. A relative text as `tomorrow` or `+1 day`, or a
     * date in another format, is not a date (`date_format` validates those). An
     * object that is a date is valid, and a `Day` is read as its text: at its
     * first instant, in the zone of the context.
     *
     * @param mixed $value The value to read.
     * @return DateTimeImmutable The date.
     * @throws ValidationException If the value is not a date.
     */
    protected function parseDate(mixed $value): DateTimeImmutable
    {
        // A day is read as its text: at its first instant, in the zone of the context.
        if ($value instanceof Day) {
            $value = $value->toString();
        }

        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (!is_string($value)) {
            throw new ValidationException('Invalid date format.');
        }

        try {
            return $this->notation->parse($value, $this->context);
        } catch (SkippedDateException $e) {
            throw new ValidationException([
                'The date does not exist in the time zone {zone}.',
                'zone' => $e->getZone(),
            ]);
        } catch (InvalidDateException) {
            throw new ValidationException('Invalid date format.');
        }
    }

    /**
     * Parses the date that a rule compares with, given as its parameter: the
     * first instant of what it says (see `parseComparisonRange()`).
     *
     * @param string $parameter The parameter, as it was written.
     * @return DateTimeImmutable
     * @throws ValidationException If the parameter is not a date.
     */
    protected function parseComparison(string $parameter): DateTimeImmutable
    {
        return $this->parseComparisonRange($parameter)['start'];
    }

    /**
     * Reads the value to compare as the instants that it covers, in the zone of
     * the context: a month (`2025-03`, or a `Month`) and a day (`2025-03-09`, or
     * a `Day`) go from their first instant to their last one, and a date with a
     * time is one instant.
     *
     * @param mixed $value The value to read, as in `parseDate()`, or a month.
     * @return array{DateTimeImmutable, DateTimeImmutable} The first and the
     * last instant.
     * @throws ValidationException If the value is not a date.
     */
    protected function parseDateRange(mixed $value): array
    {
        if ($value instanceof Month || (is_string($value) && $this->isMonth($value))) {
            try {
                $month = $value instanceof Month ? $value : Month::fromString($value);

                return [$this->calculator->startOfMonth($month), $this->calculator->endOfMonth($month)];
            } catch (SkippedDateException $e) {
                throw new ValidationException([
                    'The date does not exist in the time zone {zone}.',
                    'zone' => $e->getZone(),
                ]);
            } catch (DateException) {
                throw new ValidationException('Invalid date format.');
            }
        }

        $date = $this->parseDate($value);

        return $value instanceof Day || (is_string($value) && $this->isDay($value))
            ? [$date, $this->calculator->endOfDay($date)]
            : [$date, $date];
    }

    /**
     * Reads the parameter that a rule compares with as the instants that it
     * covers, in the zone of the context, and the text that a message writes
     * for it:
     *
     * - A year (`2025`), a month (`2025-03`) and a day (`2025-03-09`, `today`,
     *   `tomorrow` or `yesterday`) go from their first instant to their last
     *   one. They must be in the calendar (`2025-02-30` is not moved to March),
     *   and they are written as they are.
     * - Any other date (`now`, `+1 hour`, a date with a time) is one instant,
     *   read from the clock of the context, and it is written as `Y-m-d H:i:s`.
     *   It cannot say a time zone of its own (`today UTC`).
     *
     * The spaces around the parameter are not part of it.
     *
     * @param string $parameter The parameter, as it was written.
     * @return array{start: DateTimeImmutable, end: DateTimeImmutable, text: string}
     * @throws ValidationException If the parameter is not a date.
     */
    protected function parseComparisonRange(string $parameter): array
    {
        $text = trim($parameter);

        try {
            if ($this->isYear($text)) {
                $year = Period::year((int) $text);

                return $this->range($this->calculator->startOfPeriod($year), $this->calculator->endOfPeriod($year), $text);
            }

            if ($this->isMonth($text)) {
                $month = Month::fromString($text);

                return $this->range($this->calculator->startOfMonth($month), $this->calculator->endOfMonth($month), $text);
            }

            if ($this->isDay($text) || in_array(strtolower($text), self::DAYS, true)) {
                $day = $this->isDay($text) ? Day::fromString($text) : Day::fromDate($this->parser->parse($text));

                return $this->range($this->calculator->startOfDay($day), $this->calculator->endOfDay($day), $day->toString());
            }

            $date = $this->parser->parse($parameter);

            return $this->range($date, $date, $date->format('Y-m-d H:i:s'));
        } catch (DateException) {
            throw new ValidationException([
                'Invalid parameter: {parameter}',
                'parameter' => $parameter,
            ]);
        }
    }

    /**
     * The instants that a parameter covers, and its text.
     *
     * @return array{start: DateTimeImmutable, end: DateTimeImmutable, text: string}
     */
    private function range(DateTimeImmutable $start, DateTimeImmutable $end, string $text): array
    {
        return ['start' => $start, 'end' => $end, 'text' => $text];
    }

    /**
     * Tells if a text is a year: `YYYY`.
     */
    private function isYear(string $text): bool
    {
        return preg_match('/^\d{4}$/D', $text) === 1;
    }

    /**
     * Tells if a text is a month of the calendar: `YYYY-MM`.
     */
    private function isMonth(string $text): bool
    {
        return preg_match('/^\d{4}-\d{2}$/D', $text) === 1;
    }

    /**
     * Tells if a text is a day of the calendar without a time: `YYYY-MM-DD`.
     */
    private function isDay(string $text): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $text) === 1;
    }
}
