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
use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Trait\Rule\AbsoluteDateTrait;
use Derafu\Date\Enum\Weekday;
use Derafu\Date\Exception\InvalidDateException;
use Derafu\Date\Service\SystemClock;
use Derafu\Date\Support\DateParser;
use Psr\Clock\ClockInterface;

/**
 * Base of the validators of dates.
 */
abstract class AbstractDateRule implements ValidatorRuleInterface
{
    use AbsoluteDateTrait;

    /**
     * Clock that gives the current moment to the parameter `now`.
     */
    private readonly ClockInterface $clock;

    /**
     * @param ClockInterface|null $clock Clock that gives the moment of `now`.
     * The clock of the system if it is not given.
     */
    public function __construct(?ClockInterface $clock = null)
    {
        $this->clock = $clock ?? new SystemClock();
    }

    /**
     * Reads the value to validate as a date.
     *
     * A string must be an absolute date in ISO 8601: `YYYY-MM-DD`, or with a
     * time, `YYYY-MM-DDTHH:MM[:SS[.fraction]]` (a space can replace the `T`),
     * and with `Z` or an offset (`+03:00`) at the end. The date and the time
     * must exist. A relative text as `tomorrow` or `+1 day`, or a date in
     * another format, is not a date (`date_format` validates those). An object
     * that is a date is valid.
     *
     * @param mixed $value The value to read.
     * @return DateTimeImmutable The date.
     * @throws ValidationException If the value is not a date.
     */
    protected function parseDate(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (!is_string($value) || !$this->isAbsoluteDate($value)) {
            throw new ValidationException('Invalid date format.');
        }

        try {
            return DateParser::parse($value);
        } catch (InvalidDateException $e) {
            throw new ValidationException('Invalid date format.');
        }
    }

    /**
     * Parses the date that a rule compares with, given as its parameter.
     *
     * It can be relative, as `now` or `tomorrow`. Only `now` is read from the
     * clock of the rule, the other relative texts are read from the system
     * time.
     *
     * @param string $parameter The parameter, as it was written.
     * @return DateTimeImmutable
     * @throws ValidationException If the parameter is not a date.
     */
    protected function parseComparison(string $parameter): DateTimeImmutable
    {
        try {
            return $parameter === 'now' ? $this->clock->now() : DateParser::parse($parameter);
        } catch (InvalidDateException $e) {
            throw new ValidationException([
                'Invalid parameter: {parameter}',
                'parameter' => $parameter,
            ]);
        }
    }

    /**
     * Tells if a date is a Saturday or a Sunday.
     */
    protected function isWeekend(DateTimeImmutable $date): bool
    {
        return in_array(Weekday::fromDate($date), [Weekday::SATURDAY, Weekday::SUNDAY], true);
    }
}
