<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor;

use Derafu\DataProcessor\Contract\ContextAwareInterface;
use Derafu\DataProcessor\Contract\ProcessorInterface;
use Derafu\DataProcessor\Contract\RuleParserInterface;
use Derafu\DataProcessor\Contract\RuleResolverInterface;
use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Value\ValueInspector;

/**
 * Main processor that applies rules in order.
 *
 *     cast -> transform -> sanitize -> validate
 *
 * A blank value skips the first three.
 */
final class Processor implements ProcessorInterface
{
    /**
     * Circumstances of the processing, if they are not the ones that the rules
     * were registered with.
     */
    private ?ProcessorContext $context = null;

    public function __construct(
        private readonly RuleResolverInterface $resolver,
        private readonly RuleParserInterface $parser
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function withContext(ProcessorContext $context): static
    {
        $processor = clone $this;
        $processor->context = $context;

        return $processor;
    }

    /**
     * {@inheritDoc}
     */
    public function process(mixed $value, string|array|RuleSet $rules): mixed
    {
        // Parse rules to ensure a set of rules in the correct format.
        $set = $rules instanceof RuleSet ? $rules : RuleSet::fromArray($this->parser->parse($rules));

        $validationRules = $set->validate;
        $hasRequiredRule = $this->hasRequiredRule($validationRules);

        // A blank value (`null`, `''` or `[]`) has nothing to cast, transform or
        // sanitize. If the field is not required it is `null` and there is
        // nothing to validate; if it is required, the validators run and the
        // required rule says that the value is missing.
        $isBlank = ValueInspector::isBlank($value);
        if ($isBlank && !$hasRequiredRule) {
            return null;
        }

        if (!$isBlank) {
            // First, apply caster rule (only one allowed).
            if ($set->cast !== null) {
                [$rule, $parameters] = $this->resolver->resolve('cast', $set->cast);
                $rule = $this->inContext($rule);
                $value = $rule->cast($value, $parameters);
            }

            // Apply transformer rules.
            foreach ($set->transform as $ruleString) {
                [$rule, $parameters] = $this->resolver->resolve('transform', $ruleString);
                $rule = $this->inContext($rule);
                $value = $rule->transform($value, $parameters);
            }

            // Apply sanitizer rules.
            foreach ($set->sanitize as $ruleString) {
                [$rule, $parameters] = $this->resolver->resolve('sanitize', $ruleString);
                $rule = $this->inContext($rule);
                $value = $rule->sanitize($value, $parameters);
            }
        }

        // Finally apply validator rules. The value can become blank after the
        // sanitizers (for example, a text that only had characters to remove):
        // if it is not required, the rules are skipped.
        foreach ($validationRules as $ruleString) {
            [$rule, $parameters] = $this->resolver->resolve('validate', $ruleString);
            $rule = $this->inContext($rule);

            if (!$hasRequiredRule && ValueInspector::isBlank($value) && !$this->isRequiredRule($ruleString)) {
                continue;
            }

            $rule->validate($value, $parameters);
        }

        return $value;
    }

    /**
     * The rule as it works in the context of this processor: a rule that
     * depends on the context is given it; the other rules are the same.
     *
     * @template T of object
     * @param T $rule The rule as it was registered.
     * @return T
     */
    private function inContext(object $rule): object
    {
        if ($this->context === null || !$rule instanceof ContextAwareInterface) {
            return $rule;
        }

        return $rule->withContext($this->context);
    }

    /**
     * Checks if the validation rules contain a required rule.
     *
     * @param list<string> $validationRules The validation rules to check.
     * @return bool True if required rule is present, false otherwise.
     */
    private function hasRequiredRule(array $validationRules): bool
    {
        foreach ($validationRules as $ruleString) {
            if ($this->isRequiredRule($ruleString)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if a rule string represents a required rule.
     *
     * @param string $ruleString The rule string to check.
     * @return bool True if it's a required rule, false otherwise.
     */
    private function isRequiredRule(string $ruleString): bool
    {
        return explode(':', $ruleString, 2)[0] === 'required';
    }
}
