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

use Derafu\DataProcessor\Exception\RuleNotFoundException;

interface RuleRegistryInterface
{
    /**
     * Registers a transformer rule.
     *
     * The rule is given as a class, which is created without arguments the first
     * time that it is needed, or as an instance that was created with what it
     * needs (a rule that reads dates takes the parser that it reads them with).
     *
     * @param string $name
     * @param class-string<TransformerRuleInterface>|TransformerRuleInterface $rule
     * @return static
     */
    public function addTransformerRule(string $name, string|TransformerRuleInterface $rule): static;

    /**
     * Registers a sanitizer rule.
     *
     * The rule is given as a class, which is created without arguments the first
     * time that it is needed, or as an instance that was created with what it
     * needs (a rule that reads dates takes the parser that it reads them with).
     *
     * @param string $name
     * @param class-string<SanitizerRuleInterface>|SanitizerRuleInterface $rule
     * @return static
     */
    public function addSanitizerRule(string $name, string|SanitizerRuleInterface $rule): static;

    /**
     * Registers a caster rule.
     *
     * The rule is given as a class, which is created without arguments the first
     * time that it is needed, or as an instance that was created with what it
     * needs (a rule that reads dates takes the parser that it reads them with).
     *
     * @param string $name
     * @param class-string<CasterRuleInterface>|CasterRuleInterface $rule
     * @return static
     */
    public function addCasterRule(string $name, string|CasterRuleInterface $rule): static;

    /**
     * Registers a validator rule.
     *
     * The rule is given as a class, which is created without arguments the first
     * time that it is needed, or as an instance that was created with what it
     * needs (a rule that reads dates takes the parser that it reads them with).
     *
     * @param string $name
     * @param class-string<ValidatorRuleInterface>|ValidatorRuleInterface $rule
     * @return static
     */
    public function addValidatorRule(string $name, string|ValidatorRuleInterface $rule): static;

    /**
     * Gets a transformer rule by name.
     *
     * @param string $name
     * @return TransformerRuleInterface
     * @throws RuleNotFoundException
     */
    public function getTransformerRule(string $name): TransformerRuleInterface;

    /**
     * Gets a sanitizer rule by name.
     *
     * @param string $name
     * @return SanitizerRuleInterface
     * @throws RuleNotFoundException
     */
    public function getSanitizerRule(string $name): SanitizerRuleInterface;

    /**
     * Gets a caster rule by name.
     *
     * @param string $name
     * @return CasterRuleInterface
     * @throws RuleNotFoundException
     */
    public function getCasterRule(string $name): CasterRuleInterface;

    /**
     * Gets a validator rule by name.
     *
     * @param string $name
     * @return ValidatorRuleInterface
     * @throws RuleNotFoundException
     */
    public function getValidatorRule(string $name): ValidatorRuleInterface;
}
