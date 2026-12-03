<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\ValueObject;

use Derafu\Date\Service\DateContext;

/**
 * The circumstances in which a value is processed, when they are not the ones
 * that the rules were registered with: who sent the value decides them (the
 * time zone of the user that wrote a date, for example).
 *
 * Each part is optional: a part that is not given leaves the rules that use it
 * as they were registered.
 */
final readonly class ProcessorContext
{
    /**
     * @param DateContext|null $dates Time zone and clock to read and compare
     * the dates with.
     */
    public function __construct(
        private ?DateContext $dates = null,
    ) {
    }

    /**
     * Gives the time zone and the clock of the dates, if they are given.
     */
    public function getDateContext(): ?DateContext
    {
        return $this->dates;
    }
}
