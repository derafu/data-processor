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

use DateTimeInterface;
use DateTimeZone;
use Derafu\DataProcessor\Abstract\Rule\Validator\Date\AbstractDateRule;
use Derafu\DataProcessor\Contract\ContextAwareInterface;
use Derafu\DataProcessor\Contract\ProcessorInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\Rule\Caster\DateRule;
use Derafu\DataProcessor\Rule\Caster\DateTimeRule;
use Derafu\DataProcessor\Rule\Caster\TimestampRule;
use Derafu\DataProcessor\Rule\Sanitizer\TrimRule;
use Derafu\DataProcessor\Rule\Transformer\String\UppercaseRule;
use Derafu\DataProcessor\Rule\Validator\Array\InRule;
use Derafu\DataProcessor\Rule\Validator\Date\AfterOrEqualRule;
use Derafu\DataProcessor\Rule\Validator\Date\AfterRule;
use Derafu\DataProcessor\Rule\Validator\Date\BeforeOrEqualRule;
use Derafu\DataProcessor\Rule\Validator\Date\BeforeRule;
use Derafu\DataProcessor\Rule\Validator\Date\BetweenRule;
use Derafu\DataProcessor\Rule\Validator\Date\DateEqualsRule;
use Derafu\DataProcessor\Rule\Validator\Date\DateFormatRule;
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
use Derafu\TestsDataProcessor\Rule\Validator\DateZonesTest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A processor that works in another context reads and compares the dates in the
 * zone and with the clock of that context, as if its rules had been registered
 * with it: the zone of the user that wrote the dates, and not the one of the
 * application.
 */
#[CoversClass(Processor::class)]
#[CoversClass(ProcessorContext::class)]
#[CoversClass(AbstractDateRule::class)]
#[CoversClass(DateRule::class)]
#[CoversClass(DateTimeRule::class)]
#[CoversClass(TimestampRule::class)]
#[CoversClass(DateFormatRule::class)]
#[UsesClass(DefaultRuleRegistrar::class)]
#[UsesClass(RuleRegistry::class)]
#[UsesClass(RuleResolver::class)]
#[UsesClass(RuleParser::class)]
#[UsesClass(RuleSet::class)]
#[UsesClass(DateInputNotation::class)]
#[UsesClass(AfterRule::class)]
#[UsesClass(AfterOrEqualRule::class)]
#[UsesClass(BeforeRule::class)]
#[UsesClass(BeforeOrEqualRule::class)]
#[UsesClass(BetweenRule::class)]
#[UsesClass(DateEqualsRule::class)]
#[UsesClass(WeekdayRule::class)]
#[UsesClass(WeekendRule::class)]
#[UsesClass(RequiredRule::class)]
#[UsesClass(TrimRule::class)]
#[UsesClass(UppercaseRule::class)]
#[UsesClass(InRule::class)]
final class ProcessorContextTest extends TestCase
{
    /**
     * The zone of the application: none of the zones of the cases.
     */
    private const string APPLICATION_ZONE = 'Pacific/Honolulu';

    /**
     * The moment of the cases: November 28, 2026 at 23:30 in Santiago, already
     * November 29 in UTC and in Tokyo.
     */
    private const string NOW = '2026-11-28T23:30:00-03:00';

    /**
     * The processor of the application, registered in its own zone.
     */
    private function application(): ProcessorInterface
    {
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar(new DateContext(new DateTimeZone(self::APPLICATION_ZONE), new FixedClock(self::NOW))))
            ->register($registry);

        return new Processor(new RuleResolver($registry), new RuleParser());
    }

    /**
     * The context of a user that writes the dates in a zone.
     */
    private function user(string $zone): ProcessorContext
    {
        return new ProcessorContext(new DateContext(new DateTimeZone($zone), new FixedClock(self::NOW)));
    }

    /**
     * @return array<string, array{string, string, string, bool}>
     */
    public static function provideComparisonsWithTheClock(): array
    {
        return DateZonesTest::provideComparisonsWithTheClock();
    }

    #[DataProvider('provideComparisonsWithTheClock')]
    public function testTheRelativeParametersAreReadFromTheClockInTheZoneOfTheContext(
        string $zone,
        string $value,
        string $rule,
        bool $passes
    ): void {
        $processor = $this->application()->withContext($this->user($zone));

        if (!$passes) {
            $this->expectException(ValidationException::class);
        }

        $this->assertSame($value, $processor->process($value, ['validate' => [$rule]]));
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function provideTimestampsOfADate(): array
    {
        return DateZonesTest::provideTimestampsOfADate();
    }

    #[DataProvider('provideTimestampsOfADate')]
    public function testTheCastersReadTheDateInTheZoneOfTheContext(string $zone, string $text, int $timestamp): void
    {
        $processor = $this->application()->withContext($this->user($zone));

        $this->assertSame($timestamp, $processor->process($text, ['cast' => 'timestamp']));
        $this->assertSame($timestamp, $this->dateOf($processor, $text, 'datetime')->getTimestamp());
    }

    public function testTheDateOfATextIsTheDayThatItSaysInAnyZoneOfTheContext(): void
    {
        $application = $this->application();

        foreach (['America/Santiago', 'UTC', 'Asia/Tokyo'] as $zone) {
            $user = $application->withContext($this->user($zone));

            $this->assertSame('2026-11-28', $this->dayOf($user, '2026-11-28'), $zone);
            $this->assertSame('2026-11-28', $this->dayOf($user, '2026-11-28T23:30'), $zone);
            // A text that says its zone gives the day that it shows there.
            $this->assertSame('2026-11-28', $this->dayOf($user, '2026-11-28T23:30:00-03:00'), $zone);
        }
    }

    public function testTheFormatOfADateIsReadInTheZoneOfTheContext(): void
    {
        // On September 6, 2026 the clocks of Santiago skip from 00:00 to 01:00.
        $application = $this->application();

        try {
            $application->withContext($this->user('America/Santiago'))
                ->process('2026-09-06 00:30', ['validate' => ['date_format:Y-m-d H:i']]);
            $this->fail('A time that the zone of the context skips must be refused.');
        } catch (ValidationException $e) {
            $this->assertSame('The date does not exist in the time zone America/Santiago.', $e->getMessage());
        }

        $this->assertSame(
            '2026-09-06 00:30',
            $application->withContext($this->user('UTC'))->process('2026-09-06 00:30', ['validate' => ['date_format:Y-m-d H:i']])
        );
    }

    public function testTheResultDoesNotDependOnTheDefaultZoneOfPhp(): void
    {
        $previous = date_default_timezone_get();

        try {
            foreach (['UTC', 'America/Santiago', 'Asia/Tokyo'] as $default) {
                date_default_timezone_set($default);
                $processor = $this->application()->withContext($this->user('America/Santiago'));

                $this->assertSame('2026-11-28', $processor->process('2026-11-28', ['validate' => ['date_equals:today']]));
                $this->assertSame('2026-11-28T00:00:00-03:00', $this->dateOf($processor, '2026-11-28', 'datetime')->format('c'));
                $this->assertSame('2026-11-28', $this->dayOf($processor, '2026-11-28'));
            }
        } finally {
            date_default_timezone_set($previous);
        }
    }

    public function testTheProcessorOfTheApplicationDoesNotChange(): void
    {
        $application = $this->application();

        $user = $application->withContext($this->user('Asia/Tokyo'));

        $this->assertNotSame($application, $user);
        $this->assertSame(
            '2026-11-28T00:00:00-10:00',
            $this->dateOf($application, '2026-11-28', 'datetime')->format('c')
        );
        $this->assertSame('2026-11-28', $application->process('2026-11-28', ['validate' => ['date_equals:today']]));
    }

    public function testAContextWithoutDatesLeavesTheZoneOfTheApplication(): void
    {
        $processor = $this->application()->withContext(new ProcessorContext());

        $this->assertSame('2026-11-28T00:00:00-10:00', $this->dateOf($processor, '2026-11-28', 'datetime')->format('c'));
        $this->assertSame('2026-11-28', $processor->process('2026-11-28', ['validate' => ['date_equals:today']]));
    }

    public function testTheRulesThatDoNotUseTheContextWorkAsBefore(): void
    {
        $processor = $this->application()->withContext($this->user('Asia/Tokyo'));

        $this->assertSame('B', $processor->process('  b  ', [
            'transform' => ['uppercase'],
            'sanitize' => ['trim'],
            'validate' => ['required', 'in:A,B'],
        ]));
        $this->assertNull($processor->process('', ['cast' => 'date', 'validate' => ['after_or_equal:today']]));
    }

    /**
     * @return array<string, array{ContextAwareInterface}>
     */
    public static function provideRulesThatReadDates(): array
    {
        return [
            'cast date' => [new DateRule()],
            'cast datetime' => [new DateTimeRule()],
            'cast timestamp' => [new TimestampRule()],
            'date_format' => [new DateFormatRule()],
            'after_or_equal' => [new AfterOrEqualRule()],
        ];
    }

    #[DataProvider('provideRulesThatReadDates')]
    public function testARuleIsTheSameWithAContextWithoutDatesAndAnotherOneWithDates(ContextAwareInterface $rule): void
    {
        $this->assertSame($rule, $rule->withContext(new ProcessorContext()));

        $other = $rule->withContext($this->user('Asia/Tokyo'));

        $this->assertNotSame($rule, $other);
        $this->assertInstanceOf($rule::class, $other);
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
    private function dateOf(ProcessorInterface $processor, string $text, string $caster): DateTimeInterface
    {
        $date = $processor->process($text, ['cast' => $caster]);
        if (!$date instanceof DateTimeInterface) {
            self::fail('The caster must give a date.');
        }

        return $date;
    }
}
