<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Cast, sanitize, transform and validate data with simple rules.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsDataProcessor\Support;

use Derafu\DataProcessor\Support\DateInputNotation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(DateInputNotation::class)]
final class DateInputNotationTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideTexts(): array
    {
        return [
            'a date' => ['2024-05-01', true],
            'ISO 8601 with a time' => ['2024-05-01T10:30', true],
            'ISO 8601 with seconds and an offset' => ['2024-05-01T10:30:15+03:00', true],
            'ISO 8601 with Z' => ['2024-05-01T10:30:15.123Z', true],
            'the form that the databases give' => ['2024-05-01 10:30:15', true],
            'the form that the databases give, with an offset' => ['2024-05-01 10:30:15.5-03', true],
            'an offset without the colon' => ['2024-05-01T10:30:15-0300', true],
            'an offset without the colon and without seconds' => ['2024-05-01T10:30-0300', true],
            'a space and no seconds, as a datetime-local has it' => ['2024-05-01 10:30', true],
            'a space and no seconds, with a fraction of the seconds' => ['2024-05-01 10:30:15.123', true],
            'a space and only the hour' => ['2024-05-01 10', false],
            'an offset of 25 hours' => ['2024-05-01T10:30+25:00', false],
            'an offset of 25 hours without the colon' => ['2024-05-01T10:30:15+2500', false],
            'a day that does not exist' => ['2024-02-30', false],
            'a relative text' => ['tomorrow', false],
            'another format' => ['01/05/2024', false],
            'empty' => ['', false],
        ];
    }

    #[Test]
    #[DataProvider('provideTexts')]
    public function shouldAcceptTheTextsOfADate(string $text, bool $expected): void
    {
        $this->assertSame($expected, DateInputNotation::create()->isValid($text));
    }
}
