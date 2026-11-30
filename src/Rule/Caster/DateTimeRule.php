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
use Derafu\DataProcessor\Exception\CastingException;
use Derafu\Date\Contract\DateParserInterface;
use Derafu\Date\Exception\InvalidDateException;
use Derafu\Date\Exception\SkippedDateException;
use Derafu\Date\Service\DateParser;

final class DateTimeRule implements CasterRuleInterface
{
    /**
     * Reads the dates.
     */
    private readonly DateParserInterface $parser;

    /**
     * @param DateParserInterface|null $parser Reads the dates, in its time zone.
     * The one of the default zone of PHP if it is not given.
     */
    public function __construct(?DateParserInterface $parser = null)
    {
        $this->parser = $parser ?? new DateParser();
    }

    public function cast(mixed $value, array $parameters = []): DateTimeImmutable
    {
        if ($value === null) {
            throw new CastingException('Invalid datetime format: null is not valid.');
        }
        if (is_numeric($value)) {
            throw new CastingException('Invalid datetime format: numeric is not valid.');
        }
        if (!is_string($value) && !$value instanceof DateTimeInterface) {
            throw new CastingException([
                'Invalid datetime format: {type} is not valid.',
                'type' => get_debug_type($value),
            ]);
        }

        try {
            $date = is_string($value)
                ? $this->parser->parseIso8601($value)
                : $this->parser->ensure($value);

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
