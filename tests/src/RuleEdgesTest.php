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

use Derafu\DataProcessor\Contract\SanitizerRuleInterface;
use Derafu\DataProcessor\Exception\CastingException;
use Derafu\DataProcessor\Exception\RuleNotFoundException;
use Derafu\DataProcessor\Exception\SanitizationException;
use Derafu\DataProcessor\Exception\TransformationException;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\Rule\Caster\DateRule;
use Derafu\DataProcessor\Rule\Caster\DateTimeRule;
use Derafu\DataProcessor\Rule\Caster\FloatRule;
use Derafu\DataProcessor\Rule\Caster\IntegerRule;
use Derafu\DataProcessor\Rule\Caster\StringRule;
use Derafu\DataProcessor\Rule\Caster\TimestampRule;
use Derafu\DataProcessor\Rule\Sanitizer\RegexKeepRule;
use Derafu\DataProcessor\Rule\Sanitizer\RegexRemoveRule;
use Derafu\DataProcessor\Rule\Sanitizer\RemoveCharsRule;
use Derafu\DataProcessor\Rule\Sanitizer\RemovePrefixRule;
use Derafu\DataProcessor\Rule\Sanitizer\RemoveSuffixRule;
use Derafu\DataProcessor\Rule\Sanitizer\SubStringRule;
use Derafu\DataProcessor\Rule\Sanitizer\TrimRule;
use Derafu\DataProcessor\Rule\Transformer\Json\JsonDecodeRule;
use Derafu\DataProcessor\Rule\Transformer\Json\JsonEncodeRule;
use Derafu\DataProcessor\Rule\Transformer\Json\JsonToArrayRule;
use Derafu\DataProcessor\Rule\Transformer\Json\JsonToObjectRule;
use Derafu\DataProcessor\Rule\Transformer\String\LowercaseRule;
use Derafu\DataProcessor\Rule\Transformer\String\UppercaseRule;
use Derafu\DataProcessor\Rule\Validator\Date\AfterRule;
use Derafu\DataProcessor\Rule\Validator\Date\DateFormatRule;
use Derafu\DataProcessor\Rule\Validator\String\RegexRule;
use Derafu\DataProcessor\Rule\Validator\String\RequiredRule;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\DataProcessor\RuleSet;
use Derafu\DataProcessor\Support\DateInputNotation;
use Derafu\Date\Service\Notation\SqlNotation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The edges of the casters, the sanitizers, the transformers and the parts that
 * put the rules together: what each one gives at its limits, and what it says
 * when it refuses.
 */
#[CoversClass(AfterRule::class)]
#[CoversClass(CastingException::class)]
#[CoversClass(DateRule::class)]
#[CoversClass(DateTimeRule::class)]
#[CoversClass(FloatRule::class)]
#[CoversClass(IntegerRule::class)]
#[CoversClass(JsonDecodeRule::class)]
#[CoversClass(JsonEncodeRule::class)]
#[CoversClass(JsonToArrayRule::class)]
#[CoversClass(JsonToObjectRule::class)]
#[CoversClass(Processor::class)]
#[CoversClass(RegexKeepRule::class)]
#[CoversClass(RegexRemoveRule::class)]
#[CoversClass(RegexRule::class)]
#[CoversClass(RemoveCharsRule::class)]
#[CoversClass(RemovePrefixRule::class)]
#[CoversClass(RemoveSuffixRule::class)]
#[CoversClass(RuleParser::class)]
#[CoversClass(RuleRegistry::class)]
#[CoversClass(StringRule::class)]
#[CoversClass(SubStringRule::class)]
#[CoversClass(TimestampRule::class)]
#[UsesClass(DateInputNotation::class)]
#[UsesClass(DateFormatRule::class)]
#[UsesClass(DefaultRuleRegistrar::class)]
#[UsesClass(RequiredRule::class)]
#[UsesClass(RuleSet::class)]
#[UsesClass(LowercaseRule::class)]
#[UsesClass(RuleNotFoundException::class)]
#[UsesClass(RuleResolver::class)]
#[UsesClass(SanitizationException::class)]
#[UsesClass(TransformationException::class)]
#[UsesClass(TrimRule::class)]
#[UsesClass(UppercaseRule::class)]
#[UsesClass(ValidationException::class)]
final class RuleEdgesTest extends TestCase
{
    #[Test]
    public function shouldCastTheIntegersAndTheFloatsAtTheEdgesOfTheIntegers(): void
    {
        $rule = new IntegerRule();

        // An integer is not read as a float: the largest and the lowest are the same.
        $this->assertSame(PHP_INT_MAX, $rule->cast(PHP_INT_MAX));
        $this->assertSame(PHP_INT_MIN, $rule->cast(PHP_INT_MIN));
        $this->assertSame(9007199254740993, $rule->cast(9007199254740993));
        $this->assertSame(1, $rule->cast(true));
        $this->assertSame(0, $rule->cast(null));
        // The lowest float that is an integer is accepted, and the highest is not.
        $this->assertSame(PHP_INT_MIN, $rule->cast(-9.2233720368547758E+18));
        $this->assertSame(1, $rule->cast(1.0));
    }

    #[Test]
    #[DataProvider('provideValuesThatAreNotIntegers')]
    public function shouldSayWhyAValueIsNotAnInteger(mixed $value, string $message): void
    {
        try {
            (new IntegerRule())->cast($value);
            $this->fail('A value that is not an integer must be refused.');
        } catch (CastingException $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function provideValuesThatAreNotIntegers(): array
    {
        return [
            'not a number' => ['abc', 'Cannot cast non-numeric string to integer.'],
            'an array' => [[], 'Cannot cast array to integer.'],
            'an object' => [new stdClass(), 'Cannot cast stdClass to integer.'],
            'a decimal' => [1.5, 'Cannot cast non-integer number to integer.'],
            'a decimal as a text' => ['1.5', 'Cannot cast non-integer number to integer.'],
            'not a number of the floats' => [NAN, 'Cannot cast non-integer number to integer.'],
            'infinity' => [INF, 'Cannot cast out-of-range number to integer.'],
            'the first float out of the integers' => [9.2233720368547758E+18, 'Cannot cast out-of-range number to integer.'],
            'a float below the integers' => [-9.3E+18, 'Cannot cast out-of-range number to integer.'],
        ];
    }

    #[Test]
    public function shouldSayThatAnArrayCannotBeCast(): void
    {
        foreach ([[new FloatRule(), 'float'], [new StringRule(), 'string']] as [$rule, $type]) {
            try {
                $rule->cast([]);
                $this->fail('An array cannot be cast to ' . $type . '.');
            } catch (CastingException $e) {
                $this->assertSame("Cannot cast array to $type.", $e->getMessage());
            }
        }
    }

    #[Test]
    public function shouldSayThatNullIsNotADate(): void
    {
        foreach ([
            [new DateRule(), 'date'],
            [new DateTimeRule(), 'datetime'],
            [new TimestampRule(), 'timestamp'],
        ] as [$rule, $name]) {
            try {
                $rule->cast(null);
                $this->fail('Null is not a ' . $name . '.');
            } catch (CastingException $e) {
                $this->assertSame("Invalid $name format: null is not valid.", $e->getMessage());
            }
        }
    }

    #[Test]
    public function shouldReadTheDatesWithTheNotationThatItIsGiven(): void
    {
        $sql = new SqlNotation();

        // With only the form of the databases, a text of ISO 8601 is not a date.
        $this->assertSame(
            '2024-05-01',
            (new DateRule(null, $sql))->cast('2024-05-01 10:30:00')->format('Y-m-d')
        );
        foreach ([new DateRule(null, $sql), new DateTimeRule(null, $sql), new TimestampRule(null, $sql)] as $rule) {
            try {
                $rule->cast('2024-05-01T10:30:00');
                $this->fail('A text that the notation does not read must be refused.');
            } catch (CastingException $e) {
                $this->assertStringContainsString('not an absolute ISO 8601 date', $e->getMessage());
            }
        }
        try {
            (new AfterRule(null, $sql))->validate('2024-05-01T10:30:00', ['2000-01-01']);
            $this->fail('A text that the notation does not read must be refused.');
        } catch (ValidationException $e) {
            $this->assertSame('Invalid date format.', $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{SanitizerRuleInterface, list<string>}>
     */
    public static function provideSanitizersOfText(): iterable
    {
        yield 'RegexKeepRule' => [new RegexKeepRule(), ['/a/']];
        yield 'RegexRemoveRule' => [new RegexRemoveRule(), ['/a/']];
        yield 'RemoveCharsRule' => [new RemoveCharsRule(), ['a']];
        yield 'RemovePrefixRule' => [new RemovePrefixRule(), ['a']];
        yield 'RemoveSuffixRule' => [new RemoveSuffixRule(), ['a']];
        yield 'SubStringRule' => [new SubStringRule(), ['1']];
    }

    /**
     * @param list<string> $parameters
     */
    #[Test]
    #[DataProvider('provideSanitizersOfText')]
    public function shouldSayThatTheSanitizersOfTextNeedText(SanitizerRuleInterface $rule, array $parameters): void
    {
        try {
            $rule->sanitize(5, $parameters);
            $this->fail('A value that is not a text must be refused.');
        } catch (SanitizationException $e) {
            $this->assertSame('Value must be string.', $e->getMessage());
        }
    }

    #[Test]
    public function shouldCutTheTextInCharactersAndNotInBytes(): void
    {
        $rule = new SubStringRule();

        $this->assertSame('ñan', $rule->sanitize('ñandú', ['3']));
        $this->assertSame('and', $rule->sanitize('ñandú', ['1', '3']));
    }

    #[Test]
    public function shouldDecodeAJsonAsAnObjectOrAsAnArray(): void
    {
        $rule = new JsonDecodeRule();

        foreach ([$rule->transform('{"a":1}'), $rule->transform('{"a":1}', ['object'])] as $decoded) {
            $this->assertInstanceOf(stdClass::class, $decoded);
            $this->assertSame(1, $decoded->a);
        }
        $this->assertSame(['a' => 1], $rule->transform('{"a":1}', ['array']));
    }

    #[Test]
    public function shouldDecodeAJsonOfTheDeepestLevelThatItAllowsAndNotOneMore(): void
    {
        // The depth is 512 levels, and the value in the deepest one is a level too: 511 levels
        // of arrays are the most, and 512 are too many.
        $arrays = static fn (int $levels): string => str_repeat('[', $levels) . str_repeat(']', $levels);
        $objects = static fn (int $levels): string => str_repeat('{"a":', $levels - 1) . '{}' . str_repeat('}', $levels - 1);

        foreach ([
            [new JsonDecodeRule(), $arrays, ['array']],
            [new JsonToArrayRule(), $arrays, []],
            [new JsonToObjectRule(), $objects, []],
        ] as [$rule, $json, $parameters]) {
            $rule->transform($json(511), $parameters);
            try {
                $rule->transform($json(512), $parameters);
                $this->fail('A JSON that is too deep must be refused.');
            } catch (TransformationException $e) {
                $this->assertStringContainsString('depth', $e->getMessage());
            }
        }
    }

    #[Test]
    public function shouldSayThatTheJsonIsNotWhatTheRuleGives(): void
    {
        foreach ([[new JsonToArrayRule(), 'an array'], [new JsonToObjectRule(), 'an object']] as [$rule, $what]) {
            try {
                $rule->transform('5');
                $this->fail('A JSON that is not ' . $what . ' must be refused.');
            } catch (TransformationException $e) {
                $this->assertSame("JSON decoded value is not $what.", $e->getMessage());
            }
        }
    }

    #[Test]
    public function shouldEncodeAJsonWithTheCharactersAsTheyAreAndPrettyOnlyWhenAsked(): void
    {
        $rule = new JsonEncodeRule();

        $this->assertSame('["a/b","ñ"]', $rule->transform(['a/b', 'ñ']));
        // Pretty adds to the options and does not replace them, and the errors still say it.
        $this->assertSame("[\n    \"a/b\",\n    \"ñ\"\n]", $rule->transform(['a/b', 'ñ'], ['pretty']));
        try {
            $rule->transform(NAN, ['pretty']);
            $this->fail('A value that is not JSON must be refused.');
        } catch (TransformationException $e) {
            $this->assertStringContainsString('Error encoding the value to JSON', $e->getMessage());
        }
    }

    #[Test]
    public function shouldHandleTheWarningOfAPatternInsteadOfLettingPhpReportIt(): void
    {
        error_clear_last();

        try {
            (new RegexRemoveRule())->sanitize('abc', ['/(/']);
            $this->fail('A pattern that is not valid must be refused.');
        } catch (SanitizationException $e) {
            $this->assertStringStartsWith('Invalid regular expression pattern', $e->getMessage());
        }
        // A handler that gives false leaves the warning to PHP, which keeps it as the last error.
        $this->assertNull(error_get_last());

        try {
            (new RegexRule())->validate('abc', ['/(/']);
            $this->fail('A pattern that is not valid must be refused.');
        } catch (ValidationException $e) {
            $this->assertStringStartsWith('Invalid regular expression pattern', $e->getMessage());
        }
        $this->assertNull(error_get_last());
    }

    #[Test]
    public function shouldParseTheRulesWithoutTheSpacesAroundThem(): void
    {
        $parser = new RuleParser();

        $this->assertSame(['validate' => ['trim', 'lowercase']], $parser->parse('  trim|lowercase  '));
        $this->assertSame(['validate' => ['t(trim)x']], $parser->parse('t(trim)x'));
        $this->assertSame(['validate' => ['c(string)x']], $parser->parse('c(string)x'));
        $this->assertSame(['transform' => ['trim'], 'cast' => 'string'], $parser->parse('t(trim) c(string)'));
    }

    #[Test]
    public function shouldNameTheRulesThatItHasWhenARuleIsNotFound(): void
    {
        $registry = (new RuleRegistry())
            ->addTransformerRule('lower', LowercaseRule::class)
            ->addTransformerRule('upper', UppercaseRule::class)
            ->addSanitizerRule('trim', TrimRule::class)
            ->addCasterRule('text', StringRule::class)
        ;

        foreach ([
            ['getTransformerRule', 'Transformer rule "x" not found. Available rules: lower, upper.'],
            ['getSanitizerRule', 'Sanitizer rule "x" not found. Available rules: trim.'],
            ['getCasterRule', 'Caster rule "x" not found. Available rules: text.'],
        ] as [$method, $message]) {
            try {
                $registry->$method('x');
                $this->fail('A rule that does not exist must be refused.');
            } catch (RuleNotFoundException $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    #[Test]
    public function shouldTakeARuleWithParametersThatIsRequiredAsRequired(): void
    {
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($registry);
        $processor = new Processor(new RuleResolver($registry), new RuleParser());

        // A blank value with a required rule is not skipped, though the rule has a parameter.
        $this->expectException(ValidationException::class);

        $processor->process('', ['validate' => ['required:1']]);
    }
}
