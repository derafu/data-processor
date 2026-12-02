<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Cast, sanitize, transform and validate data with simple rules.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\Support;

use Derafu\Date\Service\Notation\ChainNotation;
use Derafu\Date\Service\Notation\FormatNotation;
use Derafu\Date\Service\Notation\HtmlDateTimeLocalNotation;
use Derafu\Date\Service\Notation\Iso8601Notation;
use Derafu\Date\Service\Notation\SqlNotation;

/**
 * The texts that the rules that read dates accept as a date.
 */
final class DateInputNotation
{
    /**
     * Gives the notation of the dates that the rules read: ISO 8601, the form
     * that the databases give (`2025-03-09 10:30:00`), the value of a field
     * `datetime-local` (`2025-03-09 10:30`, with the seconds optional) and the
     * offset without the colon that `DATE_ISO8601` of PHP writes
     * (`2025-03-09T10:30:00+0300`).
     */
    public static function create(): ChainNotation
    {
        return new ChainNotation(
            new Iso8601Notation(),
            new SqlNotation(),
            new HtmlDateTimeLocalNotation(),
            new FormatNotation('Y-m-d\TH:i:sO'),
            new FormatNotation('Y-m-d\TH:iO'),
        );
    }
}
