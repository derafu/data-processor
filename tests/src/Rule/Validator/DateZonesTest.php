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
use Derafu\Date\Service\DateContext;
use Derafu\Date\Service\DateParser;
use Derafu\Date\Service\FixedClock;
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
final class DateZonesTest extends TestCase
{
    /**
     * It is November 28, 2026 at 23:30 in Santiago: in UTC and in Tokyo it is
     * already November 29.
     */
    private function processor(string $zone, string $now = '2026-11-28T23:30:00-03:00'): ProcessorInterface
    {
        $parser = new DateParser(new DateContext(new DateTimeZone($zone), new FixedClock($now)));
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar($parser))->register($registry);

        return new Processor(new RuleResolver($registry), new RuleParser());
    }

    /**
     * Processes a text with a caster that gives a date.
     */
    private function dateOf(ProcessorInterface $processor, string $text, string $caster): DateTimeInterface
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
                $this->assertSame('2026-11-28T00:00:00-03:00', $this->dateOf($processor, '2026-11-28T15:45:00', 'date')->format('c'));
                $this->assertSame('2026-11-28T15:45:00-03:00', $this->dateOf($processor, '2026-11-28T15:45:00', 'datetime')->format('c'));
            }
        } finally {
            date_default_timezone_set($previous);
        }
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
     * @return array<string, array{string, string}>
     */
    public static function provideDatetimeLocalValuesTheZoneSkips(): array
    {
        return [
            'minutes, in Santiago' => ['America/Santiago', '2026-09-06T00:30'],
            'seconds, in Santiago' => ['America/Santiago', '2026-09-06T00:59:59'],
            'half an hour, in Lord Howe' => ['Australia/Lord_Howe', '2026-10-04T02:10'],
        ];
    }

    #[DataProvider('provideDatetimeLocalValuesTheZoneSkips')]
    public function testADatetimeLocalThatTheZoneSkipsIsRefusedInThatZone(string $zone, string $value): void
    {
        try {
            $this->processor($zone)->process($value, ['validate' => ['datetime_local']]);
            $this->fail('A time that the zone skips must be refused.');
        } catch (ValidationException $e) {
            $this->assertSame(sprintf('The date does not exist in the time zone %s.', $zone), $e->getMessage());
        }

        // It exists in the zones that do not skip it, and the zone of the server does not matter.
        foreach (['UTC', 'Asia/Tokyo', 'Pacific/Kiritimati'] as $other) {
            $this->assertSame($value, $this->processor($other)->process($value, ['validate' => ['datetime_local']]));
        }
    }

    public function testADatetimeLocalThatHappensTwiceOrJustAfterTheGapIsValid(): void
    {
        $processor = $this->processor('America/Santiago');

        // The clocks go forward at 00:00 on September 6, 2026: 01:00 is the first
        // time of the day. They go back at 24:00 on April 4, 2026: 23:30 happens twice.
        foreach (['2026-09-06T01:00', '2026-09-06T01:30', '2026-04-04T23:30', '2026-04-05T00:30', '2026-11-28T23:30:15'] as $value) {
            $this->assertSame($value, $processor->process($value, ['validate' => ['datetime_local']]));
        }
    }

    public function testADatetimeLocalThatIsNotOneKeepsItsOwnMessageInAnyZone(): void
    {
        $processor = $this->processor('America/Santiago');

        foreach (['2026-09-06 01:30', '2026-09-06', '2026-09-06T01:30Z', '2026-02-30T10:30', '2026-09-06T25:00'] as $value) {
            try {
                $processor->process($value, ['validate' => ['datetime_local']]);
                $this->fail('A text that is not a datetime-local must be refused.');
            } catch (ValidationException $e) {
                $this->assertSame('Invalid datetime-local format.', $e->getMessage());
            }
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

    public function testTheDateCasterGivesTheStartOfTheDayInTheZoneOfTheParser(): void
    {
        $this->assertSame(
            '2026-11-28T00:00:00-03:00',
            $this->dateOf($this->processor('America/Santiago'), '2026-11-28T15:45:00', 'date')->format('c')
        );
        $this->assertSame(
            '2026-11-28T00:00:00+09:00',
            $this->dateOf($this->processor('America/Santiago'), '2026-11-28T15:45:00+09:00', 'date')->format('c')
        );
        // The day that has no midnight starts at its first hour.
        $this->assertSame(
            '2026-09-06T01:00:00-03:00',
            $this->dateOf($this->processor('America/Santiago'), '2026-09-06', 'date')->format('c')
        );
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
