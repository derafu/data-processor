<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Cast, sanitize, transform and validate data with simple rules.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsDataProcessor\Rule\Validator;

use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Rule\Validator\Array\InRule;
use Derafu\DataProcessor\Rule\Validator\Array\UniqueRule;
use Derafu\DataProcessor\Rule\Validator\Date\BetweenRule;
use Derafu\DataProcessor\Rule\Validator\String\AlphaDashRule;
use Derafu\DataProcessor\Rule\Validator\String\ColorRule;
use Derafu\DataProcessor\Rule\Validator\String\MaxLengthRule;
use Derafu\DataProcessor\Rule\Validator\String\MinLengthRule;
use Derafu\DataProcessor\Rule\Validator\String\RegexPatternRule;
use Derafu\DataProcessor\Support\DateInputNotation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The edges of the rules of texts and arrays.
 */
#[CoversClass(AlphaDashRule::class)]
#[CoversClass(BetweenRule::class)]
#[CoversClass(ColorRule::class)]
#[CoversClass(InRule::class)]
#[CoversClass(MaxLengthRule::class)]
#[CoversClass(MinLengthRule::class)]
#[CoversClass(RegexPatternRule::class)]
#[CoversClass(UniqueRule::class)]
#[UsesClass(DateInputNotation::class)]
final class StringAndArrayEdgesTest extends TestCase
{
    /**
     * @param list<string> $parameters
     */
    private function message(ValidatorRuleInterface $rule, mixed $value, array $parameters = []): ?string
    {
        try {
            $rule->validate($value, $parameters);
        } catch (ValidationException $e) {
            return $e->getMessage();
        }

        return null;
    }

    #[Test]
    public function shouldReadTheLettersOfAnyAlphabetAsLetters(): void
    {
        $rule = new AlphaDashRule();

        $this->assertNull($this->message($rule, 'niño-año_2'));
        $this->assertNull($this->message($rule, 'ЖЗИ'));
        $this->assertSame('Value must contain only letters, numbers, dashes and underscores.', $this->message($rule, 'niño año'));
    }

    #[Test]
    public function shouldAcceptAColorOnlyIfItIsAllTheText(): void
    {
        $rule = new ColorRule();

        $this->assertNull($this->message($rule, '#aabbcc'));
        $this->assertNull($this->message($rule, '#AABBCC'));
        $this->assertNotNull($this->message($rule, 'x#aabbcc'));
        $this->assertNotNull($this->message($rule, '#aabbccx'));
        $this->assertNotNull($this->message($rule, "#aabbcc\n"));
    }

    #[Test]
    public function shouldCountTheLengthInCharactersAndNotInBytes(): void
    {
        // 'ñandú' has 5 characters and 7 bytes.
        $this->assertNull($this->message(new MaxLengthRule(), 'ñandú', ['5']));
        $this->assertNotNull($this->message(new MaxLengthRule(), 'ñandú', ['4']));
        $this->assertNull($this->message(new MinLengthRule(), 'ñandú', ['5']));
        $this->assertNotNull($this->message(new MinLengthRule(), 'ñandú', ['6']));
        $this->assertNotNull($this->message(new MinLengthRule(), 'ñ', ['2']));
    }

    #[Test]
    public function shouldCheckThatAValueIsAPatternWithTheSlashesEscaped(): void
    {
        $rule = new RegexPatternRule();

        $this->assertNull($this->message($rule, '^a/b$'));
        // A backslash takes the character that follows it as it is, also at the end.
        $this->assertNull($this->message($rule, 'ab\\/'));
        $this->assertNull($this->message($rule, 'a\\.'));
        // The text that comes before a slash is kept: a group that is not closed is an error.
        $this->assertNotNull($this->message($rule, '(a/'));
        $this->assertNotNull($this->message($rule, '(a'));
    }

    #[Test]
    public function shouldSayThatTheChoicesAreMissing(): void
    {
        $this->assertSame('Choices must be specified.', $this->message(new InRule(), 'a', []));
    }

    #[Test]
    public function shouldCompareTheItemsOfAnArrayByWhatTheyAre(): void
    {
        $rule = new UniqueRule();

        // Items of different types are never the same.
        $this->assertNull($this->message($rule, [new stdClass(), 'x']));
        $this->assertNull($this->message($rule, ['x', new stdClass()]));
        $this->assertNull($this->message($rule, [[1], 1]));
        $this->assertNull($this->message($rule, [1, [1]]));
        $this->assertNull($this->message($rule, [[1], [2]]));
        $this->assertNull($this->message($rule, [['a' => 1], ['b' => 1]]));
        // The same, with the objects that are inside an array being two objects with the same content.
        $first = new stdClass();
        $first->a = 1;
        $second = new stdClass();
        $second->a = 1;
        $this->assertSame('Array must contain unique values.', $this->message($rule, [[$first], [$second]]));
        $this->assertSame('Array must contain unique values.', $this->message($rule, [$first, $second]));
        $this->assertSame('Array must contain unique values.', $this->message($rule, [[1, 2], [1, 2]]));
    }

    #[Test]
    public function shouldAcceptABetweenOfOneDay(): void
    {
        $rule = new BetweenRule();

        $this->assertNull($this->message($rule, '2024-01-01', ['2024-01-01', '2024-01-01']));
        $this->assertNotNull($this->message($rule, '2024-01-01', ['2024-01-02', '2024-01-01']));
    }
}
