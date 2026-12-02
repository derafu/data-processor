<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsDataProcessor\Rule\Caster;

use DateTime;
use DateTimeImmutable;
use Derafu\DataProcessor\Exception\CastingException;
use Derafu\DataProcessor\Rule\Caster\TimestampRule;
use Derafu\DataProcessor\Support\DateInputNotation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TimestampRule::class)]
#[UsesClass(DateInputNotation::class)]
final class TimestampRuleTest extends TestCase
{
    private TimestampRule $rule;

    protected function setUp(): void
    {
        $this->rule = new TimestampRule();
    }

    #[DataProvider('timestampCastDataProvider')]
    public function testTimestampCast(mixed $input, int $expected): void
    {
        $result = $this->rule->cast($input);
        $this->assertSame($expected, $result);
    }

    #[DataProvider('invalidTimestampCastDataProvider')]
    public function testInvalidTimestampCast(mixed $input): void
    {
        $this->expectException(CastingException::class);
        $this->rule->cast($input);
    }

    public function testTheMessageSaysWhyTheValueIsNotValid(): void
    {
        $this->assertSame('Invalid timestamp format: null is not valid.', $this->messageOf(null));
        $this->assertSame(
            'Invalid timestamp format: not an absolute ISO 8601 date.',
            $this->messageOf('tomorrow')
        );
        $this->assertStringStartsWith('Invalid timestamp format: ', $this->messageOf('2024-01-15T10:30+25:00'));
        // What is neither text nor a date says its type, not the error of PHP.
        $this->assertSame('Invalid timestamp format: array is not valid.', $this->messageOf([2024, 1, 15]));
        $this->assertSame('Invalid timestamp format: bool is not valid.', $this->messageOf(true));
        $this->assertSame('Invalid timestamp format: stdClass is not valid.', $this->messageOf(new \stdClass()));
    }

    private function messageOf(mixed $input): string
    {
        try {
            $this->rule->cast($input);
        } catch (CastingException $e) {
            return $e->getMessage();
        }

        $this->fail('It should not be possible to cast this value.');
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    public static function timestampCastDataProvider(): array
    {
        $timestamp = (new DateTimeImmutable('2024-01-15 15:30:00'))->getTimestamp();

        return [
            'numeric_timestamp' => [$timestamp, $timestamp],
            'string_timestamp' => [(string)$timestamp, $timestamp],
            'datetime_string' => ['2024-01-15 15:30:00', $timestamp],
            'date_string' => ['2024-01-15', (new DateTimeImmutable('2024-01-15 00:00:00'))->getTimestamp()],
            'datetime' => [new DateTime('2024-01-15 15:30:00'), $timestamp],
            'datetime_immutable' => [new DateTimeImmutable('2024-01-15 15:30:00'), $timestamp],
            'iso8601_with_offset' => ['2024-01-15T15:30:00+00:00', 1705332600],
        ];
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    public static function invalidTimestampCastDataProvider(): array
    {
        return [
            'invalid_datetime' => ['not a timestamp'],
            'relative_text' => ['tomorrow'],
            'relative_offset' => ['+1 week'],
            'ambiguous_format' => ['01/02/2024'],
            'offset_that_does_not_exist' => ['2024-01-15T10:30+25:00'],
            'null' => [null],
            'array' => [[2024,1,15]],
            'boolean' => [true],
            'invalid_format' => ['2024-13-45'],
        ];
    }
}
