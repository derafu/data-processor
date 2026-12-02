<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Cast, sanitize, transform and validate data with simple rules.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\Rule\Validator\Date;

use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\Date\Service\Notation\HtmlDateNotation;

/**
 * Validates a date as `<input type="date">` sends it: `YYYY-MM-DD`.
 *
 * The day must exist in the month of the year. The text has no time zone, so
 * whether the day exists in a given zone is not checked here.
 */
final class DateRule implements ValidatorRuleInterface
{
    /**
     * {@inheritDoc}
     */
    public function validate(mixed $value, array $parameters = []): void
    {
        if (!is_string($value)) {
            throw new ValidationException('Value must be a string.');
        }

        if (!(new HtmlDateNotation())->isValid($value)) {
            throw new ValidationException('Invalid date format.');
        }
    }
}
