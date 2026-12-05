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

use Derafu\DataProcessor\Abstract\Rule\Validator\Date\AbstractDateRule;
use Derafu\DataProcessor\Exception\ValidationException;

final class BetweenRule extends AbstractDateRule
{
    public function validate(mixed $value, array $parameters = []): void
    {
        if (count($parameters) !== 2) {
            throw new ValidationException('From and to dates must be specified.');
        }

        $start = $this->parseComparisonRange($parameters[0]);
        $end = $this->parseComparisonRange($parameters[1]);
        $from = $start['start'];
        $to = $end['end'];

        if ($from > $to) {
            throw new ValidationException('From date must not be after to date.');
        }

        [$first, $last] = $this->parseDateRange($value);

        // The range is inclusive: from the start of the first parameter to the
        // end of the second one, and a day is in it if one of its instants is.
        if ($last < $from || $first > $to) {
            throw new ValidationException([
                'Date must be between {from} and {to}.',
                'from' => $start['text'],
                'to' => $end['text'],
            ]);
        }
    }
}
