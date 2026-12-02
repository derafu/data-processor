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
use Derafu\Date\Service\Notation\HtmlDateTimeLocalNotation;

/**
 * Validates a date and time as `<input type="datetime-local">` sends it:
 * `YYYY-MM-DDTHH:MM` or `YYYY-MM-DDTHH:MM:SS`.
 *
 * A local date and time has no time zone and the separator is the `T`. The date
 * must exist. The rule checks the text and nothing else: whether the time
 * exists in a given time zone depends on the zone where the text is read, not
 * on the text, so it is not checked here (`date_format` does it, in the zone of
 * its parser).
 */
final class DatetimeLocalRule implements ValidatorRuleInterface
{
    /**
     * {@inheritDoc}
     */
    public function validate(mixed $value, array $parameters = []): void
    {
        if (!is_string($value)) {
            throw new ValidationException('Value must be a string.');
        }

        if (!(new HtmlDateTimeLocalNotation())->isValid($value)) {
            throw new ValidationException('Invalid datetime-local format.');
        }
    }
}
