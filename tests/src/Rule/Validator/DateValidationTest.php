<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsDataProcessor\Rule\Validator;

use Derafu\DataProcessor\Abstract\Rule\Validator\Date\AbstractDateRule;
use Derafu\DataProcessor\Contract\ProcessorInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\Rule\Caster\DateRule;
use Derafu\DataProcessor\Rule\Caster\DateTimeRule;
use Derafu\DataProcessor\Rule\Caster\TimestampRule;
use Derafu\DataProcessor\Rule\Validator\Date\AfterOrEqualRule;
use Derafu\DataProcessor\Rule\Validator\Date\AfterRule;
use Derafu\DataProcessor\Rule\Validator\Date\BeforeOrEqualRule;
use Derafu\DataProcessor\Rule\Validator\Date\BeforeRule;
use Derafu\DataProcessor\Rule\Validator\Date\BetweenRule;
use Derafu\DataProcessor\Rule\Validator\Date\DateEqualsRule;
use Derafu\DataProcessor\Rule\Validator\Date\DateFormatRule;
use Derafu\DataProcessor\Rule\Validator\Date\DatetimeLocalRule;
use Derafu\DataProcessor\Rule\Validator\Date\WeekdayRule;
use Derafu\DataProcessor\Rule\Validator\Date\WeekendRule;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\DataProcessor\RuleSet;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Processor::class)]
#[CoversClass(DefaultRuleRegistrar::class)]
#[CoversClass(RuleRegistry::class)]
#[CoversClass(RuleResolver::class)]
#[CoversClass(RuleParser::class)]
#[CoversClass(DateFormatRule::class)]
#[CoversClass(AfterOrEqualRule::class)]
#[CoversClass(BeforeOrEqualRule::class)]
#[CoversClass(BetweenRule::class)]
#[CoversClass(DateEqualsRule::class)]
#[CoversClass(AfterRule::class)]
#[CoversClass(BeforeRule::class)]
#[CoversClass(WeekdayRule::class)]
#[CoversClass(WeekendRule::class)]
#[UsesClass(RuleSet::class)]
#[UsesClass(AbstractDateRule::class)]
#[UsesClass(DatetimeLocalRule::class)]
#[UsesClass(DateRule::class)]
#[UsesClass(DateTimeRule::class)]
#[UsesClass(TimestampRule::class)]
final class DateValidationTest extends TestCase
{
    private ProcessorInterface $processor;

    protected function setUp(): void
    {
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($registry);
        $this->processor = new Processor(new RuleResolver($registry), new RuleParser());
    }

    /**
     * @param list<string> $rules
     */
    #[DataProvider('dateFormatValidationProvider')]
    public function testDateFormatValidation(string $input, array $rules, bool $shouldPass): void
    {
        if (!$shouldPass) {
            $this->expectException(ValidationException::class);
        }

        $result = $this->processor->process($input, [
            'validate' => $rules,
        ]);

        if ($shouldPass) {
            $this->assertSame($input, $result);
        }
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    public static function dateFormatValidationProvider(): array
    {
        return [
            'valid_date_ymd' => [
                '2024-02-15',
                ['date_format:Y-m-d'],
                true,
            ],
            'invalid_date_ymd' => [
                '15-02-2024',
                ['date_format:Y-m-d'],
                false,
            ],
            'invalid_date_ymd_without_leading_zeros' => [
                '2024-2-5',
                ['date_format:Y-m-d'],
                false,
            ],
            'invalid_date_ymd_that_does_not_exist' => [
                '2024-02-31',
                ['date_format:Y-m-d'],
                false,
            ],
            'valid_date_dmy' => [
                '15/02/2024',
                ['date_format:d/m/Y'],
                true,
            ],
            'invalid_date_dmy' => [
                '2024/02/15',
                ['date_format:d/m/Y'],
                false,
            ],
            'valid_datetime' => [
                '2024-02-15 12:30:45',
                ['date_format:Y-m-d H:i:s'],
                true,
            ],
            'invalid_datetime' => [
                '2024-02-15 25:00:00',
                ['date_format:Y-m-d H:i:s'],
                false,
            ],
            'valid_custom_format_with_comma' => [
                'Feb 15, 2024',
                ['date_format:M d, Y'],
                true,
            ],
            'invalid_custom_format_1' => [
                'Feb 15 2024',
                ['date_format:M d, Y'],
                false,
            ],
            'invalid_custom_format_2' => [
                'February 15th, 2024',
                ['date_format:M d, Y'],
                false,
            ],
        ];
    }

    /**
     * @param list<string> $rules
     */
    #[DataProvider('dateComparisonProvider')]
    public function testDateComparison(string $input, array $rules, bool $shouldPass): void
    {
        if (!$shouldPass) {
            $this->expectException(ValidationException::class);
        }

        $result = $this->processor->process($input, [
            'validate' => $rules,
        ]);

        if ($shouldPass) {
            $this->assertSame($input, $result);
        }
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    public static function dateComparisonProvider(): array
    {
        return [
            'valid_after' => [
                '2024-02-16',
                ['after:2024-02-15'],
                true,
            ],
            'invalid_after' => [
                '2024-02-14',
                ['after:2024-02-15'],
                false,
            ],
            'invalid_after_same_date' => [
                '2024-02-15',
                ['after:2024-02-15'],
                false,
            ],
            'valid_after_or_equal' => [
                '2024-02-15',
                ['after_or_equal:2024-02-15'],
                true,
            ],
            'invalid_after_or_equal' => [
                '2024-02-14',
                ['after_or_equal:2024-02-15'],
                false,
            ],
            'valid_before' => [
                '2024-02-14',
                ['before:2024-02-15'],
                true,
            ],
            'invalid_before' => [
                '2024-02-16',
                ['before:2024-02-15'],
                false,
            ],
            'invalid_before_same_date' => [
                '2024-02-15',
                ['before:2024-02-15'],
                false,
            ],
            'valid_before_or_equal' => [
                '2024-02-15',
                ['before_or_equal:2024-02-15'],
                true,
            ],
            'invalid_before_or_equal' => [
                '2024-02-16',
                ['before_or_equal:2024-02-15'],
                false,
            ],
            'valid_equals' => [
                '2024-02-15',
                ['date_equals:2024-02-15'],
                true,
            ],
            'invalid_equals' => [
                '2024-02-16',
                ['date_equals:2024-02-15'],
                false,
            ],
            'invalid_equals_earlier_date' => [
                '2024-02-14',
                ['date_equals:2024-02-15'],
                false,
            ],
        ];
    }

    /**
     * @param list<string> $rules
     */
    #[DataProvider('relativeDateValidationProvider')]
    public function testRelativeDateValidation(string $input, array $rules, bool $shouldPass): void
    {
        if (!$shouldPass) {
            $this->expectException(ValidationException::class);
        }

        $result = $this->processor->process($input, [
            'validate' => $rules,
        ]);

        if ($shouldPass) {
            $this->assertSame($input, $result);
        }
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    public static function relativeDateValidationProvider(): array
    {
        return [
            'valid_after_now' => [
                '2099-01-01',
                ['after:now'],
                true,
            ],
            'invalid_after_now' => [
                '2000-01-01',
                ['after:now'],
                false,
            ],
            'valid_before_now' => [
                '2000-01-01',
                ['before:now'],
                true,
            ],
            'invalid_before_now' => [
                '2099-01-01',
                ['before:now'],
                false,
            ],
            'valid_after_relative' => [
                '2024-02-20',
                ['after:2024-02-19'],
                true,
            ],
            'invalid_after_relative' => [
                '2024-02-18',
                ['after:2024-02-19'],
                false,
            ],
            'valid_before_relative' => [
                '2024-02-10',
                ['before:2024-02-11'],
                true,
            ],
            'invalid_before_relative' => [
                '2024-02-12',
                ['before:2024-02-11'],
                false,
            ],
        ];
    }

    /**
     * @param list<string> $rules
     */
    #[DataProvider('weekendWeekdayValidationProvider')]
    public function testWeekendWeekdayValidation(string $input, array $rules, bool $shouldPass): void
    {
        if (!$shouldPass) {
            $this->expectException(ValidationException::class);
        }

        $result = $this->processor->process($input, [
            'validate' => $rules,
        ]);

        if ($shouldPass) {
            $this->assertSame($input, $result);
        }
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    public static function weekendWeekdayValidationProvider(): array
    {
        return [
            'valid_weekday' => [
                '2024-02-15', // Thursday.
                ['weekday'],
                true,
            ],
            'invalid_weekday' => [
                '2024-02-17', // Saturday.
                ['weekday'],
                false,
            ],
            'invalid_weekday_sunday' => [
                '2024-02-18', // Sunday.
                ['weekday'],
                false,
            ],
            'valid_weekend' => [
                '2024-02-17', // Saturday.
                ['weekend'],
                true,
            ],
            'valid_weekend_sunday' => [
                '2024-02-18', // Sunday.
                ['weekend'],
                true,
            ],
            'invalid_weekend' => [
                '2024-02-15', // Thursday.
                ['weekend'],
                false,
            ],
        ];
    }

    /**
     * @param list<string> $rules
     */
    #[DataProvider('betweenValidationProvider')]
    public function testBetweenValidation(string $input, array $rules, bool $shouldPass): void
    {
        if (!$shouldPass) {
            $this->expectException(ValidationException::class);
        }

        $result = $this->processor->process($input, [
            'validate' => $rules,
        ]);

        if ($shouldPass) {
            $this->assertSame($input, $result);
        }
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    public static function betweenValidationProvider(): array
    {
        return [
            'valid_between_middle' => [
                '2024-02-15',
                ['between:2024-02-01,2024-02-29'],
                true,
            ],
            'valid_between_lower_bound' => [
                '2024-02-01',
                ['between:2024-02-01,2024-02-29'],
                true,
            ],
            'valid_between_upper_bound' => [
                '2024-02-29',
                ['between:2024-02-01,2024-02-29'],
                true,
            ],
            'invalid_between_before_range' => [
                '2024-01-31',
                ['between:2024-02-01,2024-02-29'],
                false,
            ],
            'invalid_between_after_range' => [
                '2024-03-01',
                ['between:2024-02-01,2024-02-29'],
                false,
            ],
            'invalid_between_missing_params' => [
                '2024-02-15',
                ['between:2024-02-01'],
                false,
            ],
            'invalid_between_bad_date_value' => [
                'not-a-date',
                ['between:2024-02-01,2024-02-29'],
                false,
            ],
        ];
    }
}
