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
use Derafu\DataProcessor\Rule\Validator\Numeric\DecimalRule;
use Derafu\DataProcessor\Rule\Validator\Numeric\DigitsRangeRule;
use Derafu\DataProcessor\Rule\Validator\Numeric\DigitsRule;
use Derafu\DataProcessor\Rule\Validator\Numeric\IntegerRule;
use Derafu\DataProcessor\Rule\Validator\Numeric\MultipleOfRule;
use Derafu\DataProcessor\Rule\Validator\Numeric\RangeRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The edges of the numeric rules: the limits are inside, and what is outside of
 * them says why.
 */
#[CoversClass(DecimalRule::class)]
#[CoversClass(DigitsRangeRule::class)]
#[CoversClass(DigitsRule::class)]
#[CoversClass(IntegerRule::class)]
#[CoversClass(MultipleOfRule::class)]
#[CoversClass(RangeRule::class)]
final class NumericEdgesTest extends TestCase
{
    /**
     * @param list<string> $parameters
     */
    private function message(ValidatorRuleInterface $rule, mixed $value, array $parameters): ?string
    {
        try {
            $rule->validate($value, $parameters);
        } catch (ValidationException $e) {
            return $e->getMessage();
        }

        return null;
    }

    #[Test]
    public function shouldAcceptTheNumberOfDecimalsOfTheLimitsOfARange(): void
    {
        $rule = new DecimalRule();

        // From 2 to 4 decimals: both ends are valid, and the outside is not.
        $this->assertNull($this->message($rule, '1.25', ['2', '4']));
        $this->assertNull($this->message($rule, '1.2500', ['2', '4']));
        $this->assertSame('Decimal places must be between 2 and 4.', $this->message($rule, '1.2', ['2', '4']));
        $this->assertSame('Decimal places must be between 2 and 4.', $this->message($rule, '1.25000', ['2', '4']));
        // The minimum is the first parameter and the maximum is the second one.
        $this->assertNull($this->message($rule, '1.2', ['1', '3']));
        $this->assertNull($this->message($rule, '1.234', ['1', '3']));
    }

    #[Test]
    #[DataProvider('provideDigits')]
    public function shouldCountTheDigitsOfANumberAsWellAsOfATextOfDigits(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->message(new DigitsRangeRule(), $value, ['3', '5']));
    }

    /**
     * @return array<string, array{mixed, string|null}>
     */
    public static function provideDigits(): array
    {
        return [
            'an integer of the minimum' => [123, null],
            'an integer of the maximum' => [12345, null],
            'an integer of one digit less' => [12, 'Must have between 3 and 5 digits.'],
            'an integer of one digit more' => [123456, 'Must have between 3 and 5 digits.'],
            'a text of the minimum' => ['123', null],
            'a text of the maximum' => ['12345', null],
            'a text of one digit less' => ['12', 'Must have between 3 and 5 digits.'],
            'a text of one digit more' => ['123456', 'Must have between 3 and 5 digits.'],
            'a text that is not digits' => ['12a', 'Value must contain only digits.'],
        ];
    }

    #[Test]
    public function shouldCountTheDigitsOfAnIntegerInTheExactRule(): void
    {
        $rule = new DigitsRule();

        $this->assertNull($this->message($rule, 12345, ['5']));
        $this->assertNull($this->message($rule, '12345', ['5']));
        $this->assertSame('Must have exactly 4 digits.', $this->message($rule, 12345, ['4']));
    }

    #[Test]
    public function shouldAcceptAnIntegerThatIsAnIntegerType(): void
    {
        $rule = new IntegerRule();

        $this->assertNull($this->message($rule, 5, []));
        $this->assertNull($this->message($rule, -5, []));
        $this->assertNull($this->message($rule, '5', []));
        $this->assertSame('Value must be an integer.', $this->message($rule, 5.5, []));
        $this->assertSame('Value must be an integer.', $this->message($rule, '5.5', []));
    }

    #[Test]
    public function shouldAcceptTheLimitsOfARangeAndSayTheLimitsInOrder(): void
    {
        $rule = new RangeRule();

        $this->assertNull($this->message($rule, 1, ['1', '10']));
        $this->assertNull($this->message($rule, 10, ['1', '10']));
        $this->assertNull($this->message($rule, '5.5', ['1', '10']));
        $this->assertSame('Must be between 1 and 10.', $this->message($rule, 0.99, ['1', '10']));
        $this->assertSame('Must be between 1 and 10.', $this->message($rule, 10.01, ['1', '10']));
    }

    #[Test]
    #[DataProvider('provideMultiples')]
    public function shouldTellWhetherANumberIsAMultipleOfAnother(string|int|float $value, string $multiple, bool $expected): void
    {
        $message = $this->message(new MultipleOfRule(), $value, [$multiple]);

        $this->assertSame($expected ? null : "Must be a multiple of $multiple.", $message);
    }

    /**
     * @return array<string, array{string|int|float, string, bool}>
     */
    public static function provideMultiples(): array
    {
        return [
            'a multiple' => ['10', '5', true],
            'not a multiple' => ['11', '5', false],
            'another multiple' => ['35', '7', true],
            'another one that is not' => ['36', '7', false],
            'a multiple of a number with zeros at the end' => ['30', '10', true],
            'not a multiple of a number with zeros at the end' => ['15', '10', false],
            'zero' => ['0', '5', true],
            'a negative number' => ['-10', '5', true],
            'a negative number that is not' => ['-11', '5', false],
            'a number with a plus sign' => ['+10', '5', true],
            'a decimal multiple' => ['1.5', '0.5', true],
            'not a decimal multiple' => ['1.6', '0.5', false],
            'a decimal with zeros at the end' => ['0.30', '0.10', true],
            'a decimal of a multiple that is whole' => ['0.5', '5', false],
            'a decimal with a zero at the end is its value' => ['0.30', '0.5', false],
            'a decimal with a zero at the end that is a multiple' => ['0.50', '0.5', true],
            'a decimal with a zero at the end and a multiple of two digits' => ['1.20', '0.4', true],
            'a multiple with a zero at the end' => ['0.6', '0.30', true],
            'a multiple with a zero at the end that is not' => ['0.5', '0.30', false],
            'an exponent' => ['1e2', '50', true],
            'an exponent that is not' => ['1e2', '30', false],
            'an exponent of three digits' => ['5e3', '1000', true],
            'a negative exponent' => ['5e-1', '0.5', true],
            'a negative exponent that is not' => ['5e-1', '0.3', false],
            'a multiple with an exponent' => ['10', '1e1', true],
            'a multiple with an exponent that is not' => ['15', '1e1', false],
            'an exponent with a decimal' => ['1.5e1', '5', true],
            'spaces around the number' => [' 10 ', '5', true],
            'spaces around a number that is not a multiple' => [' 11 ', '5', false],
            'an integer type' => [10, '5', true],
            'a float type' => [1.5, '0.5', true],
            'a multiple of the largest size' => ['24691357802469134', '12345678901234567', true],
            'not a multiple of the largest size' => ['24691357802469135', '12345678901234567', false],
        ];
    }

    #[Test]
    public function shouldRefuseAMultipleOfMoreDigitsThanItCanDivideWith(): void
    {
        $rule = new MultipleOfRule();

        // 17 digits is the largest, and 18 is refused with the parameter as it was written.
        $this->assertNull($this->message($rule, '12345678901234567', ['12345678901234567']));
        $this->assertSame('Invalid parameter: 123456789012345678', $this->message($rule, '1', ['123456789012345678']));
    }
}
