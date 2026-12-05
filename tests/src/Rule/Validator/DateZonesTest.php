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

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Derafu\DataProcessor\Abstract\Rule\Validator\Date\AbstractDateRule;
use Derafu\DataProcessor\Contract\ProcessorInterface;
use Derafu\DataProcessor\Exception\CastingException;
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
use Derafu\DataProcessor\Rule\Validator\String\RequiredRule;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\DataProcessor\RuleSet;
use Derafu\DataProcessor\Support\DateInputNotation;
use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Date\Service\DateContext;
use Derafu\Date\Service\FixedClock;
use Derafu\Date\ValueObject\Day;
use Derafu\Date\ValueObject\Month;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The date rules read the dates in the time zone and with the clock of the
 * parser that the registrar gives them: whatever the zone of the server is.
 */
#[CoversClass(DefaultRuleRegistrar::class)]
#[CoversClass(AbstractDateRule::class)]
#[CoversClass(DateFormatRule::class)]
#[CoversClass(DatetimeLocalRule::class)]
#[CoversClass(DateRule::class)]
#[CoversClass(DateTimeRule::class)]
#[CoversClass(TimestampRule::class)]
#[CoversClass(AfterRule::class)]
#[CoversClass(AfterOrEqualRule::class)]
#[CoversClass(BeforeRule::class)]
#[CoversClass(BeforeOrEqualRule::class)]
#[CoversClass(BetweenRule::class)]
#[CoversClass(DateEqualsRule::class)]
#[CoversClass(WeekdayRule::class)]
#[CoversClass(WeekendRule::class)]
#[UsesClass(Processor::class)]
#[UsesClass(RuleRegistry::class)]
#[UsesClass(RuleResolver::class)]
#[UsesClass(RuleParser::class)]
#[UsesClass(RuleSet::class)]
#[UsesClass(RequiredRule::class)]
#[UsesClass(DateInputNotation::class)]
#[UsesClass(ProcessorContext::class)]
final class DateZonesTest extends TestCase
{
    private const array ZONES = [
        'America/Santiago',
        'Australia/Lord_Howe',
        'UTC',
        'Asia/Tokyo',
        'Pacific/Kiritimati',
    ];

    /**
     * It is November 28, 2026 at 23:30 in Santiago: in UTC and in Tokyo it is
     * already November 29.
     */
    private function processor(string $zone, string $now = '2026-11-28T23:30:00-03:00'): ProcessorInterface
    {
        $parser = new DateContext(new DateTimeZone($zone), new FixedClock($now));
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar($parser))->register($registry);

        return new Processor(new RuleResolver($registry), new RuleParser());
    }

    /**
     * Processes a text with the caster of days, and gives the day as text.
     */
    private function dayOf(ProcessorInterface $processor, string $text): string
    {
        $day = $processor->process($text, ['cast' => 'date']);
        if (!$day instanceof Day) {
            self::fail('The caster must give a day.');
        }

        return $day->toString();
    }

    /**
     * Processes a text with a caster that gives a date.
     */
    private function dateOf(ProcessorInterface $processor, Day|string $text, string $caster): DateTimeInterface
    {
        $date = $processor->process($text, ['cast' => $caster]);
        if (!$date instanceof DateTimeInterface) {
            self::fail('The caster must give a date.');
        }

        return $date;
    }

    /**
     * @return array<string, array{string, string, string, bool}>
     */
    public static function provideComparisonsWithTheClock(): array
    {
        return [
            'today, in the zone of the clock' => ['America/Santiago', '2026-11-28', 'after_or_equal:today', true],
            'today, in a zone where it is already the next day (UTC)' => ['UTC', '2026-11-28', 'after_or_equal:today', false],
            'today, in a zone where it is already the next day (Tokyo)' => ['Asia/Tokyo', '2026-11-28', 'after_or_equal:today', false],
            'the day after, in UTC' => ['UTC', '2026-11-29', 'after_or_equal:today', true],
            'equal to today' => ['America/Santiago', '2026-11-28', 'date_equals:today', true],
            'not equal to today, in UTC' => ['UTC', '2026-11-28', 'date_equals:today', false],
            'before tomorrow' => ['America/Santiago', '2026-11-28', 'before:tomorrow', true],
            'not before tomorrow' => ['America/Santiago', '2026-11-29', 'before:tomorrow', false],
            'before tomorrow, in UTC' => ['UTC', '2026-11-29', 'before:tomorrow', true],
            'before or equal to today' => ['America/Santiago', '2026-11-28', 'before_or_equal:today', true],
            'before or equal to today, in UTC' => ['UTC', '2026-11-29', 'before_or_equal:today', true],
            'after today for before_or_equal, in Santiago' => ['America/Santiago', '2026-11-29', 'before_or_equal:today', false],
            'in a range of days' => ['America/Santiago', '2026-12-05', 'between:today,+7 days', true],
            'out of a range of days' => ['America/Santiago', '2026-12-06', 'between:today,+7 days', false],
            'after now, at the same second' => ['America/Santiago', '2026-11-28T23:30:00-03:00', 'after:now', false],
            'after now, a second later' => ['America/Santiago', '2026-11-28T23:30:01-03:00', 'after:now', true],
            'after now, with another offset' => ['America/Santiago', '2026-11-29T02:30:01Z', 'after:now', true],
            'a Saturday is the weekend' => ['America/Santiago', '2026-11-28', 'weekend', true],
            'a Saturday is not a weekday' => ['Asia/Tokyo', '2026-11-28', 'weekday', false],
            'a Monday is a weekday' => ['UTC', '2026-11-30', 'weekday', true],
        ];
    }

    #[DataProvider('provideComparisonsWithTheClock')]
    public function testTheRelativeParametersAreReadFromTheClockInTheZoneOfTheParser(
        string $zone,
        string $value,
        string $rule,
        bool $passes
    ): void {
        $processor = $this->processor($zone);

        if (!$passes) {
            $this->expectException(ValidationException::class);
        }

        $this->assertSame($value, $processor->process($value, ['validate' => [$rule]]));
    }

    public function testTheResultDoesNotDependOnTheDefaultZoneOfPhp(): void
    {
        $previous = date_default_timezone_get();

        try {
            foreach (['UTC', 'America/Santiago', 'Asia/Tokyo', 'Pacific/Kiritimati'] as $default) {
                date_default_timezone_set($default);
                $processor = $this->processor('America/Santiago');

                $this->assertSame('2026-11-28', $processor->process('2026-11-28', ['validate' => ['date_equals:today']]));
                $this->assertSame(1795834800, $processor->process('2026-11-28', ['cast' => 'timestamp']));
                $this->assertSame('2026-11-28', $this->dayOf($processor, '2026-11-28T15:45:00'));
                $this->assertSame('2026-11-28T15:45:00-03:00', $this->dateOf($processor, '2026-11-28T15:45:00', 'datetime')->format('c'));
            }
        } finally {
            date_default_timezone_set($previous);
        }
    }

    /**
     * A day is compared as the whole day, from its first instant to its last
     * one, and a date with a time as one instant. It is November 28, 2026 at
     * 23:30 in Santiago.
     *
     * @return array<string, array{string, string, bool}>
     */
    public static function provideDaysAndInstants(): array
    {
        return [
            // An instant of the day, against the day.
            'an instant of today is not after today' => ['2026-11-28T15:00', 'after:today', false],
            'an instant of today is after or equal to today' => ['2026-11-28T15:00', 'after_or_equal:today', true],
            'an instant of today is not before today' => ['2026-11-28T15:00', 'before:today', false],
            'an instant of today is before or equal to today' => ['2026-11-28T15:00', 'before_or_equal:today', true],
            'an instant of today is equal to today' => ['2026-11-28T15:00', 'date_equals:today', true],
            'an instant of the last day is between two days' => ['2026-11-28T15:00', 'between:yesterday,today', true],
            'an instant of the first day is between two days' => ['2026-11-28T15:00', 'between:today,tomorrow', true],
            'a day without midnight is read from its first hour' => ['2026-09-06T01:00', 'after_or_equal:2026-09-06', true],
            'an instant of a day written as a date' => ['2026-11-28T15:00', 'before_or_equal:2026-11-28', true],
            'an instant of a day written as a date is not after it' => ['2026-11-28T15:00', 'after:2026-11-28', false],
            'a day written with capitals' => ['2026-11-28T15:00', 'date_equals:Today', true],
            'a parameter with a time before the day is an instant' => ['2026-11-28T15:00', 'date_equals:10:00 2026-11-28', false],
            'a parameter with a time before the day is that instant' => ['2026-11-28T10:00', 'date_equals:10:00 2026-11-28', true],
            // The limits of the day.
            'the first instant of the day is equal to it' => ['2026-11-28T00:00', 'date_equals:2026-11-28', true],
            'the first instant of the day is after or equal to it' => ['2026-11-28T00:00', 'after_or_equal:2026-11-28', true],
            'the last instant of the day is equal to it' => ['2026-11-28T23:59:59.999', 'date_equals:2026-11-28', true],
            'the last instant of the day is before or equal to it' => ['2026-11-28T23:59:59.999', 'before_or_equal:2026-11-28', true],
            'the last instant of the day before is before it' => ['2026-11-27T23:59:59.999', 'before:2026-11-28', true],
            'the last instant of the day before is not equal to it' => ['2026-11-27T23:59:59.999', 'date_equals:2026-11-28', false],
            'the first instant of the next day is after it' => ['2026-11-29T00:00', 'after:2026-11-28', true],
            'the first instant of the next day is not before or equal to it' => ['2026-11-29T00:00', 'before_or_equal:2026-11-28', false],
            'a day without midnight starts at its first hour' => ['2026-09-06T01:00', 'date_equals:2026-09-06', true],
            'the end of the day before a day without midnight' => ['2026-09-05T23:59:59', 'date_equals:2026-09-06', false],
            // A day, against an instant: now is 23:30 of today.
            'today is after or equal to now' => ['2026-11-28', 'after_or_equal:now', true],
            'today is before or equal to now' => ['2026-11-28', 'before_or_equal:now', true],
            'today is equal to now' => ['2026-11-28', 'date_equals:now', true],
            'today is not after now' => ['2026-11-28', 'after:now', false],
            'today is not before now' => ['2026-11-28', 'before:now', false],
            'yesterday is before now' => ['2026-11-27', 'before:now', true],
            'tomorrow is after now' => ['2026-11-29', 'after:now', true],
            // The spaces around a parameter.
            'a day after a comma and a space' => ['2026-11-28T15:00', 'between:2026-11-01, 2026-11-28', true],
            'a day after a space' => ['2026-11-28T15:00', 'date_equals: 2026-11-28', true],
            'a day before a line break' => ['2026-11-28T15:00', "date_equals:2026-11-28\n", true],
            'a relative day between spaces' => ['2026-11-28T15:00', 'date_equals: today ', true],
            // The same instant.
            'not before now at the same instant' => ['2026-11-28T23:30:00-03:00', 'before:now', false],
            'between now and now at the same instant' => ['2026-11-28T23:30:00-03:00', 'between:now,now', true],
            'the first instant of a range of days' => ['2026-11-28T00:00', 'between:today,tomorrow', true],
            'the last instant of a range of days' => ['2026-11-28T23:59:59.999999', 'between:yesterday,today', true],
            // A range that starts at an instant and ends on a day.
            'a range from an instant to the end of its day' => ['2026-11-28T16:00', 'between:2026-11-28T15:00,2026-11-28', true],
            'before the instant where the range starts' => ['2026-11-28T14:59', 'between:2026-11-28T15:00,2026-11-28', false],
        ];
    }

    #[DataProvider('provideDaysAndInstants')]
    public function testADayIsComparedAsTheWholeDay(string $value, string $rule, bool $passes): void
    {
        $processor = $this->processor('America/Santiago');

        if (!$passes) {
            $this->expectException(ValidationException::class);
        }

        $this->assertSame($value, $processor->process($value, ['validate' => [$rule]]));
    }

    public function testTheValueIsReadInTheZoneOfTheContextThatTheProcessorReceives(): void
    {
        $tokyo = new ProcessorContext(new DateContext(new DateTimeZone('Asia/Tokyo'), new FixedClock('2026-11-28T23:30:00-03:00')));
        $processor = $this->processor('America/Santiago')->withContext($tokyo);

        // Both are 10:00 in Tokyo.
        $this->assertSame('2026-11-28T10:00', $processor->process('2026-11-28T10:00', ['validate' => ['date_equals:2026-11-28T10:00']]));
    }

    public function testAParameterThatIsNotADayOfTheCalendarIsInvalid(): void
    {
        $messages = [];
        foreach (['America/Santiago' => ['2026-02-30', ' 2026-02-30', '2027-02-29', '2026-13-01', '0000-12-31'], 'Pacific/Apia' => ['2011-12-30']] as $zone => $parameters) {
            foreach ($parameters as $parameter) {
                try {
                    $this->processor($zone)->process('2026-03-02', ['validate' => ['date_equals:' . $parameter]]);
                    $messages[$parameter] = 'valid';
                } catch (ValidationException $e) {
                    $messages[$parameter] = $e->getMessage();
                }
            }
        }

        // Samoa skipped December 30, 2011.
        $this->assertSame([
            '2026-02-30' => 'Invalid parameter: 2026-02-30',
            ' 2026-02-30' => 'Invalid parameter:  2026-02-30',
            '2027-02-29' => 'Invalid parameter: 2027-02-29',
            '2026-13-01' => 'Invalid parameter: 2026-13-01',
            '0000-12-31' => 'Invalid parameter: 0000-12-31',
            '2011-12-30' => 'Invalid parameter: 2011-12-30',
        ], $messages);
    }

    public function testTheMessageOfARangeWritesItsDaysAsDaysAndItsInstantsWithTheirTime(): void
    {
        $processor = $this->processor('America/Santiago');
        $messages = [];
        foreach (['between:2026-11-28T12:00,2026-11-28T18:00', 'between:2026-11-29,2026-11-30', 'between:2026-11-28T12:00,tomorrow'] as $rule) {
            try {
                $processor->process('2026-11-28T10:00', ['validate' => [$rule]]);
                $messages[$rule] = 'valid';
            } catch (ValidationException $e) {
                $messages[$rule] = $e->getMessage();
            }
        }

        $this->assertSame([
            'between:2026-11-28T12:00,2026-11-28T18:00' => 'Date must be between 2026-11-28 12:00:00 and 2026-11-28 18:00:00.',
            'between:2026-11-29,2026-11-30' => 'Date must be between 2026-11-29 and 2026-11-30.',
            'between:2026-11-28T12:00,tomorrow' => 'Date must be between 2026-11-28 12:00:00 and 2026-11-29.',
        ], $messages);
    }

    /**
     * A year and a month are compared as the whole year and the whole month. It
     * is November 28, 2026 at 23:30 in Santiago.
     *
     * @return array<string, array{Month|string, string, bool}>
     */
    public static function provideYearsAndMonths(): array
    {
        return [
            // A year as the parameter.
            'a day of the year is before or equal to it' => ['2026-06-15', 'before_or_equal:2026', true],
            'a day of the year is after or equal to it' => ['2026-06-15', 'after_or_equal:2026', true],
            'a day of the year is equal to it' => ['2026-06-15', 'date_equals:2026', true],
            'the last instant of the year is equal to it' => ['2026-12-31T23:59:59.999999', 'date_equals:2026', true],
            'the first instant of the next year is not equal to it' => ['2027-01-01T00:00', 'date_equals:2026', false],
            'the last instant of the year before is not after or equal to it' => ['2025-12-31T23:59:59.999999', 'after_or_equal:2026', false],
            'a day of the year is not after it' => ['2026-12-31', 'after:2026', false],
            'a day of the year is after the year before' => ['2026-01-01', 'after:2025', true],
            'the last day of a range of years' => ['2026-12-31', 'between:2025,2026', true],
            'a parameter that ends with a year is an instant' => ['2026-01-01T00:00', 'date_equals:1 Jan 2026', true],
            // A month as the parameter.
            'an instant of the month is before or equal to it' => ['2026-11-30T15:00', 'before_or_equal:2026-11', true],
            'a day of the month is equal to it' => ['2026-11-30', 'date_equals:2026-11', true],
            'the first instant of the month is after or equal to it' => ['2026-11-01T00:00', 'after_or_equal:2026-11', true],
            'the end of the month before is not after or equal to it' => ['2026-10-31T23:59:59.999999', 'after_or_equal:2026-11', false],
            'the first instant of the next month is not before or equal to it' => ['2026-12-01T00:00', 'before_or_equal:2026-11', false],
            'a day of the last month of a range' => ['2026-12-15', 'between:2026-11,2026-12', true],
            'a month after a space' => ['2026-11-30', 'date_equals: 2026-11', true],
            'a parameter with a time before the month is an instant' => ['2026-11-01T10:00', 'date_equals:10:00 2026-11', true],
            // A month as the value.
            'this month is after or equal to today' => ['2026-11', 'after_or_equal:today', true],
            'this month is equal to today' => ['2026-11', 'date_equals:today', true],
            'this month is not after today' => ['2026-11', 'after:today', false],
            'the month before is not after or equal to today' => ['2026-10', 'after_or_equal:today', false],
            'the next month is after today' => ['2026-12', 'after:today', true],
            'a month is before the first day of the next one' => ['2026-11', 'before:2026-12-01', true],
            'a month is not before its last day' => ['2026-11', 'before:2026-11-30', false],
            'a month is in a range of months' => ['2026-11', 'between:2026-10,2026-11', true],
            'a month after another month' => ['2026-12', 'after:2026-11', true],
            'a month as an object' => [Month::of(2026, 11), 'date_equals:2026-11-15', true],
        ];
    }

    #[DataProvider('provideYearsAndMonths')]
    public function testAYearAndAMonthAreComparedAsTheWholeYearAndTheWholeMonth(Month|string $value, string $rule, bool $passes): void
    {
        if (!$passes) {
            $this->expectException(ValidationException::class);
        }

        $this->assertSame($value, $this->processor('America/Santiago')->process($value, ['validate' => [$rule]]));
    }

    public function testARuleOfItsOwnReadsTheFirstInstantOfAParameter(): void
    {
        $context = new DateContext(new DateTimeZone('America/Santiago'), new FixedClock('2026-11-28T23:30:00-03:00'));
        // A rule of an application: the value must be the start of what the parameter says.
        $rule = new class ($context) extends AbstractDateRule {
            public function validate(mixed $value, array $parameters = []): void
            {
                if ($this->parseDate($value) != $this->parseComparison($parameters[0])) {
                    throw new ValidationException('Must be the start.');
                }
            }
        };

        $rule->validate('2026-01-01T00:00', ['2026']);
        $rule->validate('2026-11-01T00:00', ['2026-11']);
        $rule->validate('2026-09-06T01:00', ['2026-09-06']);
        $rule->validate('2026-11-28T00:00', ['today']);

        $this->expectException(ValidationException::class);

        $rule->validate('2026-12-31T00:00', ['2026']);
    }

    public function testTheErrorsOfTheYearsAndTheMonths(): void
    {
        $messages = [];
        foreach ([
            ['America/Santiago', '2026-03-02', 'date_equals:0000'],
            ['America/Santiago', '2026-03-02', 'date_equals:2026-13'],
            ['America/Santiago', '2026-13', 'date_equals:2026-11'],
            ['America/Santiago', '2026-11', 'weekday'],
            // Kiritimati skipped December 31, 1994: its December has no end.
            ['Pacific/Kiritimati', '1994-12', 'date_equals:1994-12-15'],
            ['Pacific/Kiritimati', '1994-12-15', 'date_equals:1994-12'],
            ['America/Santiago', '2026-12-04T20:00', 'after:2026'],
            ['America/Santiago', '2026-12-15', 'before:2026-11'],
            ['America/Santiago', '2027-01-15', 'between:2026-11,2026-12'],
        ] as [$zone, $value, $rule]) {
            try {
                $this->processor($zone)->process($value, ['validate' => [$rule]]);
                $messages[] = 'valid';
            } catch (ValidationException $e) {
                $messages[] = $e->getMessage();
            }
        }

        $this->assertSame([
            'Invalid parameter: 0000',
            'Invalid parameter: 2026-13',
            'Invalid date format.',
            'Invalid date format.',
            'The date does not exist in the time zone Pacific/Kiritimati.',
            'Invalid parameter: 1994-12',
            'Must be after 2026.',
            'Must be before 2026-11.',
            'Date must be between 2026-11 and 2026-12.',
        ], $messages);
    }

    public function testTheMessageWritesADayAsADayAndAnInstantWithItsTime(): void
    {
        $processor = $this->processor('America/Santiago');
        $messages = [];
        foreach (['after:today', 'after:now', 'before:yesterday', 'date_equals:2026-11-27', 'before_or_equal:2026-11-27T10:00'] as $rule) {
            try {
                $processor->process('2026-11-28T15:00', ['validate' => [$rule]]);
                $messages[$rule] = 'valid';
            } catch (ValidationException $e) {
                $messages[$rule] = $e->getMessage();
            }
        }

        $this->assertSame([
            'after:today' => 'Must be after 2026-11-28.',
            'after:now' => 'Must be after 2026-11-28 23:30:00.',
            'before:yesterday' => 'Must be before 2026-11-27.',
            'date_equals:2026-11-27' => 'Must be equal to 2026-11-27.',
            'before_or_equal:2026-11-27T10:00' => 'Must be before or equal to 2026-11-27 10:00:00.',
        ], $messages);
    }

    public function testAParameterCannotSayATimeZoneOfItsOwn(): void
    {
        $processor = $this->processor('America/Santiago');

        foreach (['today UTC', 'tomorrow Asia/Tokyo', 'noon +09:00'] as $parameter) {
            try {
                $processor->process('2026-11-28', ['validate' => ['after:' . $parameter]]);
                $this->fail('A parameter that says a zone must be refused.');
            } catch (ValidationException $e) {
                $this->assertSame('Invalid parameter: ' . $parameter, $e->getMessage());
            }
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideRulesThatReadAValue(): array
    {
        return [
            'after' => ['after:2026-01-01'],
            'after_or_equal' => ['after_or_equal:2026-01-01'],
            'before' => ['before:2027-01-01'],
            'before_or_equal' => ['before_or_equal:2027-01-01'],
            'between' => ['between:2026-01-01,2027-01-01'],
            'date_equals' => ['date_equals:2026-09-06'],
            'weekday' => ['weekday'],
            'weekend' => ['weekend'],
        ];
    }

    #[DataProvider('provideRulesThatReadAValue')]
    public function testAValueThatTheZoneSkipsIsNotADate(string $rule): void
    {
        // The clocks go forward in Santiago on September 6, 2026 at 00:00, and in Lord
        // Howe on October 4, 2026 at 02:00 (by half an hour): these times do not exist
        // there. Two zones, so that the rule cannot pass with the zone of the server.
        foreach ([
            ['America/Santiago', '2026-09-06T00:30'],
            ['Australia/Lord_Howe', '2026-10-04T02:10'],
        ] as [$zone, $skipped]) {
            try {
                $this->processor($zone)->process($skipped, ['validate' => [$rule]]);
                $this->fail('A time that the zone skips must be refused.');
            } catch (ValidationException $e) {
                $this->assertSame(sprintf('The date does not exist in the time zone %s.', $zone), $e->getMessage());
            }
        }

        // It exists where the zone does not skip it.
        foreach (['UTC', 'Asia/Tokyo'] as $zone) {
            $this->processor($zone)->process('2026-09-06T00:30', ['validate' => ['required']]);
            $this->addToAssertionCount(1);
        }
    }

    public function testAValueThatTheZoneSkipsIsAcceptedWhenItHasAnOffsetOrNoTime(): void
    {
        $processor = $this->processor('America/Santiago');

        $this->assertSame(
            '2026-09-06T00:30:00-03:00',
            $processor->process('2026-09-06T00:30:00-03:00', ['validate' => ['after:2026-01-01']])
        );
        $this->assertSame('2026-09-06', $processor->process('2026-09-06', ['validate' => ['after:2026-01-01']]));
        $this->assertSame('2026-09-06', $processor->process('2026-09-06', ['validate' => ['weekend']]));
    }

    public function testAnObjectThatIsADateIsValidInAnyZone(): void
    {
        $date = new \DateTimeImmutable('2026-09-06 00:30', new DateTimeZone('UTC'));

        $this->processor('America/Santiago')->process($date, ['validate' => ['after:2026-01-01']]);
        $this->addToAssertionCount(1);
    }

    public function testTheFormatOfADateIsNotValidWhenTheZoneSkipsTheTime(): void
    {
        $processor = $this->processor('America/Santiago');

        try {
            $processor->process('2026-09-06 00:30', ['validate' => ['date_format:Y-m-d H:i']]);
            $this->fail('A time that the zone skips must be refused.');
        } catch (ValidationException $e) {
            $this->assertSame('The date does not exist in the time zone America/Santiago.', $e->getMessage());
        }

        $this->assertSame(
            '2026-09-06 00:30',
            $this->processor('UTC')->process('2026-09-06 00:30', ['validate' => ['date_format:Y-m-d H:i']])
        );
        $this->assertSame(
            '2026-09-06 01:30',
            $processor->process('2026-09-06 01:30', ['validate' => ['date_format:Y-m-d H:i']])
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideDatetimeLocalValuesThatSomeZoneSkips(): array
    {
        return [
            'minutes, skipped in Santiago' => ['2026-09-06T00:30'],
            'seconds, skipped in Santiago' => ['2026-09-06T00:59:59'],
            'half an hour, skipped in Lord Howe' => ['2026-10-04T02:10'],
            'after the gap, in Santiago' => ['2026-09-06T01:00'],
            'twice, in Santiago' => ['2026-04-04T23:30'],
        ];
    }

    #[DataProvider('provideDatetimeLocalValuesThatSomeZoneSkips')]
    public function testADatetimeLocalIsValidInEveryZoneWhetherOrNotTheZoneHasThatTime(string $value): void
    {
        // The text of a datetime-local has no zone: the time that a zone skips
        // is valid in all of them, and only `date_format` looks at the zone.
        foreach (self::ZONES as $zone) {
            $this->assertSame($value, $this->processor($zone)->process($value, ['validate' => ['datetime_local']]));
        }
    }

    public function testTheFormatOfATextThatIsNotADateKeepsItsOwnMessage(): void
    {
        $processor = $this->processor('America/Santiago');

        foreach (['2026-02-30', 'tomorrow', "2026-11-28\0", '28/11/2026'] as $text) {
            try {
                $processor->process($text, ['validate' => ['date_format:Y-m-d']]);
                $this->fail('A text that is not a date in the format must be refused.');
            } catch (ValidationException $e) {
                $this->assertSame('Must match format Y-m-d.', $e->getMessage());
            }
        }
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function provideTimestampsOfADate(): array
    {
        return [
            'origin' => ['UTC', '2026-11-28', 1795824000],
            'behind, with daylight saving time' => ['America/Santiago', '2026-11-28', 1795834800],
            'ahead' => ['Asia/Tokyo', '2026-11-28', 1795791600],
            'a time in Santiago' => ['America/Santiago', '2026-11-28T10:30:00', 1795872600],
            'a date that has an offset keeps it' => ['America/Santiago', '2026-11-28T10:30:00+09:00', 1795829400],
            'a day that has no midnight starts at 01:00' => ['America/Santiago', '2026-09-06', 1788667200],
        ];
    }

    #[DataProvider('provideTimestampsOfADate')]
    public function testTheCastersReadTheDateInTheZoneOfTheParser(string $zone, string $text, int $timestamp): void
    {
        $processor = $this->processor($zone);

        $this->assertSame($timestamp, $processor->process($text, ['cast' => 'timestamp']));
        $this->assertSame($timestamp, $this->dateOf($processor, $text, 'datetime')->getTimestamp());
    }

    public function testTheDateCasterGivesTheDayThatTheDateShows(): void
    {
        $processor = $this->processor('America/Santiago');
        $days = [];
        foreach (['2026-11-28T15:45:00', '2026-11-28T23:45:00+09:00', '2026-09-06', new DateTimeImmutable('2026-11-29T01:00:00+09:00'), Day::of(2026, 11, 28)] as $value) {
            $day = $processor->process($value, ['cast' => 'date']);
            $this->assertInstanceOf(Day::class, $day);
            $days[] = $day->toString();
        }

        // A text without a zone in the zone of the parser, and a text or a date with
        // a zone in their own: the day that they show there.
        $this->assertSame(['2026-11-28', '2026-11-28', '2026-09-06', '2026-11-29', '2026-11-28'], $days);
    }

    public function testTheOtherCastersReadADayAtItsFirstInstantInTheZoneOfTheParser(): void
    {
        $processor = $this->processor('America/Santiago');

        $this->assertSame('2026-11-28T00:00:00-03:00', $this->dateOf($processor, Day::of(2026, 11, 28), 'datetime')->format('c'));
        $this->assertSame(1795834800, $processor->process(Day::of(2026, 11, 28), ['cast' => 'timestamp']));
        // The day that has no midnight starts at its first hour.
        $this->assertSame('2026-09-06T01:00:00-03:00', $this->dateOf($processor, Day::of(2026, 9, 6), 'datetime')->format('c'));
    }

    /**
     * It is November 28, 2026 at 23:30 in Santiago.
     *
     * @return array<string, array{Day, string, bool}>
     */
    public static function provideDaysThatAreCompared(): array
    {
        return [
            'today is after or equal to today' => [Day::of(2026, 11, 28), 'after_or_equal:today', true],
            'yesterday is not after or equal to today' => [Day::of(2026, 11, 27), 'after_or_equal:today', false],
            'today is not after today' => [Day::of(2026, 11, 28), 'after:today', false],
            'today is equal to now' => [Day::of(2026, 11, 28), 'date_equals:now', true],
            'today contains an instant of it' => [Day::of(2026, 11, 28), 'date_equals:2026-11-28T15:00', true],
            'today is before tomorrow' => [Day::of(2026, 11, 28), 'before:tomorrow', true],
            'today is before or equal to an instant of it' => [Day::of(2026, 11, 28), 'before_or_equal:2026-11-28T00:00', true],
            'today is between two days' => [Day::of(2026, 11, 28), 'between:yesterday,today', true],
            'a Saturday is the weekend' => [Day::of(2026, 11, 28), 'weekend', true],
            'a Saturday is not a weekday' => [Day::of(2026, 11, 28), 'weekday', false],
        ];
    }

    #[DataProvider('provideDaysThatAreCompared')]
    public function testADayIsComparedAsTheWholeDayAsItsText(Day $value, string $rule, bool $passes): void
    {
        if (!$passes) {
            $this->expectException(ValidationException::class);
        }

        $this->assertSame($value, $this->processor('America/Santiago')->process($value, ['validate' => [$rule]]));
    }

    public function testTheDayThatTheCasterGivesIsValidatedAsTheWholeDay(): void
    {
        $processor = $this->processor('America/Santiago');
        $rules = ['cast' => 'date', 'validate' => ['after_or_equal:today']];

        $day = $processor->process('2026-11-28', $rules);
        $this->assertInstanceOf(Day::class, $day);
        $this->assertSame('2026-11-28', $day->toString());

        $this->expectException(ValidationException::class);

        $processor->process('2026-11-27', $rules);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideCasters(): array
    {
        return ['date' => ['date'], 'datetime' => ['datetime'], 'timestamp' => ['timestamp']];
    }

    #[DataProvider('provideCasters')]
    public function testTheCastersRefuseATimeThatTheZoneSkips(string $caster): void
    {
        foreach ([
            ['America/Santiago', '2026-09-06T00:30'],
            ['Australia/Lord_Howe', '2026-10-04T02:10'],
        ] as [$zone, $skipped]) {
            try {
                $this->processor($zone)->process($skipped, ['cast' => $caster]);
                $this->fail('A time that the zone skips must be refused.');
            } catch (CastingException $e) {
                $this->assertSame(
                    sprintf('Invalid %s format: The date %s does not exist in the time zone %s.', $caster, $skipped, $zone),
                    $e->getMessage()
                );
            }
        }
    }

    #[DataProvider('provideCasters')]
    public function testTheCastersRefuseWhatIsNotAnAbsoluteDate(string $caster): void
    {
        foreach (['tomorrow', '2026-02-30', "2026-11-28\n"] as $text) {
            try {
                $this->processor('UTC')->process($text, ['cast' => $caster]);
                $this->fail('A text that is not an absolute date must be refused.');
            } catch (CastingException $e) {
                $this->assertSame(
                    sprintf('Invalid %s format: not an absolute ISO 8601 date.', $caster),
                    $e->getMessage()
                );
            }
        }
    }
}
