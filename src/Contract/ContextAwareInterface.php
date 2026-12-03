<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\Contract;

use Derafu\DataProcessor\ValueObject\ProcessorContext;

/**
 * Something that depends on the circumstances of the processing (a processor
 * or a rule): it can give a copy of itself that works in another context.
 */
interface ContextAwareInterface
{
    /**
     * The same object, working in the given context. It takes from the context
     * only the parts that it uses, and it works as before if none of them is
     * given.
     *
     * @param ProcessorContext $context The circumstances of the processing.
     * @return static A new object; this one does not change.
     */
    public function withContext(ProcessorContext $context): static;
}
