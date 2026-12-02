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
use Derafu\DataProcessor\Rule\Validator\Financial\BicRule;
use Derafu\DataProcessor\Rule\Validator\Financial\CardNumberRule;
use Derafu\DataProcessor\Rule\Validator\Financial\IbanRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The edges of the rules of the numbers of the banks and the cards.
 */
#[CoversClass(BicRule::class)]
#[CoversClass(CardNumberRule::class)]
#[CoversClass(IbanRule::class)]
final class FinancialEdgesTest extends TestCase
{
    private function message(ValidatorRuleInterface $rule, string $value): ?string
    {
        try {
            $rule->validate($value);
        } catch (ValidationException $e) {
            return $e->getMessage();
        }

        return null;
    }

    /**
     * Numbers of test of the card networks: the lengths from 13 to 19 digits, odd
     * and even, so that every digit is doubled or not as the algorithm of Luhn says.
     *
     * @return array<string, array{string, string|null}>
     */
    public static function provideCardNumbers(): array
    {
        return [
            'a Visa of 13 digits, the shortest' => ['4222222222222', null],
            'an American Express of 15 digits' => ['378282246310005', null],
            'a Visa of 16 digits' => ['4111111111111111', null],
            'a Mastercard of 16 digits' => ['5555555555554444', null],
            'a JCB of 16 digits' => ['3530111333300000', null],
            'a Diners Club of 14 digits' => ['36227206271667', null],
            'a Maestro of 19 digits, the longest' => ['6799990100000000019', null],
            'spaces and dashes' => ['4111-1111 1111-1111', null],
            'one digit less than the shortest' => ['411111111111', 'Invalid card number length.'],
            'one digit more than the longest' => ['67999901000000000191', 'Invalid card number length.'],
            'a wrong last digit' => ['4111111111111112', 'Invalid card number checksum.'],
            'a wrong digit of 13' => ['4222222222223', 'Invalid card number checksum.'],
            'a wrong digit of 19' => ['6799990100000000010', 'Invalid card number checksum.'],
            'two digits that are swapped' => ['4111111111111151', 'Invalid card number checksum.'],
            'a letter' => ['4111111111111a11', 'Invalid card number format.'],
        ];
    }

    #[Test]
    #[DataProvider('provideCardNumbers')]
    public function shouldCheckTheNumberOfACardWithTheAlgorithmOfLuhn(string $number, ?string $expected): void
    {
        $this->assertSame($expected, $this->message(new CardNumberRule(), $number));
    }

    #[Test]
    public function shouldAcceptAnIbanInLowerCaseAndRefuseWhatHasMoreAroundIt(): void
    {
        $rule = new IbanRule();

        $this->assertNull($this->message($rule, 'DE89 3704 0044 0532 0130 00'));
        $this->assertNull($this->message($rule, 'de89 3704 0044 0532 0130 00'));
        // Something before or after the IBAN is not an IBAN, whatever its country is.
        $this->assertSame('Invalid IBAN format.', $this->message($rule, '!DE89370400440532013000'));
        $this->assertSame('Invalid IBAN format.', $this->message($rule, 'DE89370400440532013000!'));
        $this->assertSame('Invalid IBAN checksum.', $this->message($rule, 'DE89370400440532013001'));
    }

    #[Test]
    public function shouldAcceptABicInLowerCase(): void
    {
        $rule = new BicRule();

        $this->assertNull($this->message($rule, 'DEUTDEFF'));
        $this->assertNull($this->message($rule, 'deutdeff'));
        $this->assertNull($this->message($rule, 'deutdeffxxx'));
        $this->assertSame('Invalid BIC format.', $this->message($rule, 'DEUTDEF'));
        $this->assertSame('Invalid country code in BIC.', $this->message($rule, 'DEUTZZFF'));
    }
}
