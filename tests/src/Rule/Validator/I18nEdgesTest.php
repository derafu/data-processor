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
use Derafu\DataProcessor\Rule\Validator\I18n\CountryRule;
use Derafu\DataProcessor\Rule\Validator\I18n\LanguageRule;
use Derafu\DataProcessor\Rule\Validator\I18n\TimezoneRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The edges of the rules of countries, languages and time zones.
 */
#[CoversClass(CountryRule::class)]
#[CoversClass(LanguageRule::class)]
#[CoversClass(TimezoneRule::class)]
final class I18nEdgesTest extends TestCase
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

    #[Test]
    public function shouldAcceptACountryInLowerCase(): void
    {
        $rule = new CountryRule();

        $this->assertNull($this->message($rule, 'CL'));
        $this->assertNull($this->message($rule, 'cl'));
        $this->assertSame('Invalid country code.', $this->message($rule, 'ZZ'));
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function provideLanguages(): array
    {
        return [
            'a language' => ['es', null],
            'a language of three letters' => ['fil', null],
            'a language in upper case' => ['ES', null],
            'a language and a region' => ['es-CL', null],
            'a language and a region with an underscore' => ['es_CL', null],
            'a region in lower case' => ['es-cl', null],
            'a language and a region in lower case' => ['ES-cl', null],
            'a language that does not exist' => ['zz', 'Invalid language code.'],
            'a region that does not exist' => ['es-ZZ', 'Invalid language code.'],
            'something before the language' => ['1es', 'Invalid language code.'],
            'a space before the language' => [' es', 'Invalid language code.'],
            'something after the region' => ['es-CL1', 'Invalid language code.'],
            'a language of four letters' => ['span', 'Invalid language code.'],
        ];
    }

    #[Test]
    #[DataProvider('provideLanguages')]
    public function shouldAcceptALanguageWithOrWithoutItsRegion(string $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->message(new LanguageRule(), $value));
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function provideTimezones(): array
    {
        return [
            'an identifier' => ['America/Santiago', null],
            'UTC' => ['UTC', null],
            'the lowest offset' => ['UTC-12', null],
            'the highest offset' => ['UTC+14', null],
            'an offset of two digits' => ['UTC+10', null],
            'an offset of one digit' => ['UTC+3', null],
            'an offset below the lowest' => ['UTC-13', 'Invalid timezone identifier.'],
            'an offset above the highest' => ['UTC+15', 'Invalid timezone identifier.'],
            'something before the offset' => ['xUTC+3', 'Invalid timezone identifier.'],
            'something after the offset' => ['UTC+3x', 'Invalid timezone identifier.'],
            'an offset of three digits' => ['UTC+100', 'Invalid timezone identifier.'],
            'an identifier that does not exist' => ['America/Nowhere', 'Invalid timezone identifier.'],
        ];
    }

    #[Test]
    #[DataProvider('provideTimezones')]
    public function shouldAcceptATimezoneOrAnOffsetThatExists(string $value, ?string $expected): void
    {
        $this->assertSame($expected, $this->message(new TimezoneRule(), $value));
    }
}
