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

final class DateTimeRule implements CasterRuleInterface, ContextAwareInterface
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

    public function cast(mixed $value, array $parameters = []): DateTimeImmutable
    {
        if ($value === null) {
            throw new CastingException('Invalid datetime format: null is not valid.');
        }
        if (is_numeric($value)) {
            throw new CastingException('Invalid datetime format: numeric is not valid.');
        }
        // A day is read as its text: at its first instant, in the zone of the context.
        if ($value instanceof Day) {
            $value = $value->toString();
        }
        if (!is_string($value) && !$value instanceof DateTimeInterface) {
            throw new CastingException([
                'Invalid datetime format: {type} is not valid.',
                'type' => get_debug_type($value),
            ]);
        }

        try {
            $date = is_string($value)
                ? $this->notation->parse($value, $this->context)
                : DateTimeImmutable::createFromInterface($value);

            return $date;
        } catch (SkippedDateException $e) {
            throw new CastingException([
                'Invalid datetime format: {reason}',
                'reason' => $e->getMessage(),
            ]);
        } catch (InvalidDateException) {
            throw new CastingException('Invalid datetime format: not an absolute ISO 8601 date.');
        }
    }
}
