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
use Derafu\Date\Service\Notation\Iso8601Notation;
use Derafu\Date\Service\Notation\SqlNotation;
use Derafu\Date\ValueObject\Instant;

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
     *
     * A text without a zone is read in the zone of the context. The value of a
     * field `datetime-local` is read by ISO 8601 (with the `T`), by the form of
     * the databases (with a space and the seconds) and by `Y-m-d H:i` (with a
     * space and without the seconds).
     *
     * @return ChainNotation<Instant>
     */
    public static function create(): ChainNotation
    {
        return new ChainNotation(
            new Iso8601Notation(),
            new SqlNotation(),
            new FormatNotation('Y-m-d H:i'),
            new FormatNotation('Y-m-d\TH:i:sO'),
            new FormatNotation('Y-m-d\TH:iO'),
        );
    }
}
