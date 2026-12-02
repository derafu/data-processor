<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\Rule\Validator\Date;

use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\Date\Service\Notation\HtmlTimeNotation;

/**
 * Validates a time as `<input type="time">` sends it: `HH:MM` or `HH:MM:SS`.
 *
 * The hour goes from `00` to `23`, and minutes and seconds from `00` to `59`.
 */
final class TimeRule implements ValidatorRuleInterface
{
    /**
     * {@inheritDoc}
     */
    public function validate(mixed $value, array $parameters = []): void
    {
        if (!is_string($value)) {
            throw new ValidationException('Value must be a string.');
        }

        if (!(new HtmlTimeNotation())->isValid($value)) {
            throw new ValidationException('Invalid time format.');
        }
    }
}
