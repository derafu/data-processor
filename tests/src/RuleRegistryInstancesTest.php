<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsDataProcessor;

use Derafu\DataProcessor\Exception\RuleNotFoundException;
use Derafu\DataProcessor\Rule\Caster\StringRule;
use Derafu\DataProcessor\Rule\Sanitizer\TrimRule;
use Derafu\DataProcessor\Rule\Transformer\String\UppercaseRule;
use Derafu\DataProcessor\Rule\Validator\String\MinLengthRule;
use Derafu\DataProcessor\RuleRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A rule is registered as a class, which is created the first time that it is
 * needed, or as an instance that was created with what it needs.
 */
#[CoversClass(RuleRegistry::class)]
final class RuleRegistryInstancesTest extends TestCase
{
    /**
     * @return array<string, array{string, class-string}>
     */
    public static function provideCategories(): array
    {
        return [
            'transformer' => ['Transformer', UppercaseRule::class],
            'sanitizer' => ['Sanitizer', TrimRule::class],
            'caster' => ['Caster', StringRule::class],
            'validator' => ['Validator', MinLengthRule::class],
        ];
    }

    /**
     * Registers a rule of a category: a class or an instance.
     */
    private function add(RuleRegistry $registry, string $category, string $name, string|object $rule): void
    {
        $method = 'add' . $category . 'Rule';
        $registry->$method($name, $rule);
    }

    /**
     * Gives the rule of a category with a name.
     */
    private function get(RuleRegistry $registry, string $category, string $name): object
    {
        $method = 'get' . $category . 'Rule';
        $rule = $registry->$method($name);
        if (!is_object($rule)) {
            self::fail('The registry must give an object.');
        }

        return $rule;
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('provideCategories')]
    public function testAnInstanceIsGivenAsItIs(string $category, string $class): void
    {
        $registry = new RuleRegistry();
        $rule = new $class();

        $this->add($registry, $category, 'mine', $rule);

        $given = $this->get($registry, $category, 'mine');
        $this->assertSame($rule, $given);
        $this->assertSame($given, $this->get($registry, $category, 'mine'));
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('provideCategories')]
    public function testAClassIsCreatedOnceAndSharedByTheNamesThatUseIt(string $category, string $class): void
    {
        $registry = new RuleRegistry();

        $this->add($registry, $category, 'one', $class);
        $this->add($registry, $category, 'two', $class);

        $first = $this->get($registry, $category, 'one');
        $this->assertInstanceOf($class, $first);
        $this->assertSame($first, $this->get($registry, $category, 'one'));
        $this->assertSame($first, $this->get($registry, $category, 'two'));
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('provideCategories')]
    public function testAnInstanceAndAClassReplaceEachOther(string $category, string $class): void
    {
        $registry = new RuleRegistry();
        $instance = new $class();

        $this->add($registry, $category, 'mine', $class);
        $byClass = $this->get($registry, $category, 'mine');
        $this->add($registry, $category, 'mine', $instance);

        $this->assertSame($instance, $this->get($registry, $category, 'mine'));
        $this->assertNotSame($byClass, $instance);

        $this->add($registry, $category, 'mine', $class);
        $this->assertSame($byClass, $this->get($registry, $category, 'mine'));
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('provideCategories')]
    public function testTwoInstancesOfTheSameClassAreDifferentRules(string $category, string $class): void
    {
        $registry = new RuleRegistry();
        $one = new $class();
        $two = new $class();

        $this->add($registry, $category, 'one', $one);
        $this->add($registry, $category, 'two', $two);

        $this->assertSame($one, $this->get($registry, $category, 'one'));
        $this->assertSame($two, $this->get($registry, $category, 'two'));
    }

    public function testARuleThatWasNotRegisteredIsNotFoundWhateverWasGiven(): void
    {
        $registry = (new RuleRegistry())->addValidatorRule('mine', new MinLengthRule());

        $this->expectException(RuleNotFoundException::class);
        $this->expectExceptionMessage('Validator rule "other" not found. Available rules: mine.');

        $registry->getValidatorRule('other');
    }
}
