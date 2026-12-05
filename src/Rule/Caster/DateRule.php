<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\Rule\Caster;

use DateTimeImmutable;
use DateTimeInterface;
use Derafu\DataProcessor\Contract\CasterRuleInterface;
use Derafu\DataProcessor\Contract\ContextAwareInterface;
use Derafu\DataProcessor\Exception\CastingException;
use Derafu\DataProcessor\Support\DateInputNotation;
use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Date\Contract\NotationParserInterface;
use Derafu\Date\Exception\InvalidDateException;
use Derafu\Date\Exception\SkippedDateException;
use Derafu\Date\Service\DateContext;
use Derafu\Date\ValueObject\Day;

final class DateRule implements CasterRuleInterface, ContextAwareInterface
{
    /**
     * Time zone to read the dates in.
     */
    private readonly DateContext $context;

    /**
     * Reads the dates.
     *
     * @var NotationParserInterface<DateTimeImmutable>
     */
    private readonly NotationParserInterface $notation;

    /**
     * @param DateContext|null $context Time zone to read the dates in. The
     * default zone of PHP if it is not given.
     * @param NotationParserInterface<DateTimeImmutable>|null $notation Reads the text of a date. ISO
     * 8601, the form that the databases give and the offset without the colon
     * if it is not given.
     */
    public function __construct(?DateContext $context = null, ?NotationParserInterface $notation = null)
    {
        $this->context = $context ?? new DateContext();
        $this->notation = $notation ?? DateInputNotation::create();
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

        return new self($dates, $this->notation);
    }

    /**
     * Gives the day of the calendar of a date: the one that a text says, read
     * in the zone of the context when it does not say its own, the one that a
     * date shows in its own zone, or the day itself.
     */
    public function cast(mixed $value, array $parameters = []): Day
    {
        if ($value === null) {
            throw new CastingException('Invalid date format: null is not valid.');
        }
        if (is_numeric($value)) {
            throw new CastingException('Invalid date format: numeric is not valid.');
        }
        if ($value instanceof Day) {
            return $value;
        }
        if (!is_string($value) && !$value instanceof DateTimeInterface) {
            throw new CastingException([
                'Invalid date format: {type} is not valid.',
                'type' => get_debug_type($value),
            ]);
        }

        try {
            return Day::fromDate(is_string($value) ? $this->notation->parse($value, $this->context) : $value);
        } catch (SkippedDateException $e) {
            throw new CastingException([
                'Invalid date format: {reason}',
                'reason' => $e->getMessage(),
            ]);
        } catch (InvalidDateException) {
            throw new CastingException('Invalid date format: not an absolute ISO 8601 date.');
        }
    }
}
