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
use Derafu\DataProcessor\Trait\Rule\AbsoluteDateTrait;
use Derafu\Date\Exception\InvalidDateException;
use Derafu\Date\Support\DateParser;

final class DateTimeRule implements CasterRuleInterface
{
    use AbsoluteDateTrait;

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

        if (is_string($value) && !$this->isAbsoluteDate($value)) {
            throw new CastingException('Invalid datetime format: not an absolute ISO 8601 date.');
        }

        try {
            return DateParser::ensure($value);
        } catch (InvalidDateException $e) {
            throw new CastingException([
                'Invalid datetime format: {reason}',
                'reason' => $e->getMessage(),
            ]);
        }
    }
}
