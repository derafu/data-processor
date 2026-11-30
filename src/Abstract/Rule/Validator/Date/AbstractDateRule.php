<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\Abstract\Rule\Validator\Date;

use DateTimeImmutable;
use DateTimeInterface;
use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\Date\Contract\DateParserInterface;
use Derafu\Date\Exception\InvalidDateException;
use Derafu\Date\Exception\SkippedDateException;
use Derafu\Date\Service\DateParser;

/**
 * Base of the validators of dates.
 *
 * The dates are read with a parser, which has the time zone and the clock: a
 * date without a zone (`2025-03-09`) is read in the zone of the parser, and
 * `today`, `tomorrow` and the other relative texts are read from its clock.
 */
abstract class AbstractDateRule implements ValidatorRuleInterface
{
    /**
     * Reads the dates.
     */
    private readonly DateParserInterface $parser;

    /**
     * @param DateParserInterface|null $parser Reads the dates, in its time zone
     * and with its clock. The one of the default zone of PHP and the clock of the
     * system if it is not given.
     */
    public function __construct(?DateParserInterface $parser = null)
    {
        $this->parser = $parser ?? new DateParser();
    }

    /**
     * Reads the value to validate as a date.
     *
     * A string must be an absolute date in ISO 8601: `YYYY-MM-DD`, or with a
     * time, `YYYY-MM-DDTHH:MM[:SS[.fraction]]` (a space can replace the `T`),
     * and with `Z` or an offset (`+03:00`) at the end. The date and the time
     * must exist, also in the time zone: a time that it skips when the clocks go
     * forward is not a date. A relative text as `tomorrow` or `+1 day`, or a
     * date in another format, is not a date (`date_format` validates those). An
     * object that is a date is valid.
     *
     * @param mixed $value The value to read.
     * @return DateTimeImmutable The date.
     * @throws ValidationException If the value is not a date.
     */
    protected function parseDate(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (!is_string($value)) {
            throw new ValidationException('Invalid date format.');
        }

        try {
            return $this->parser->parseIso8601($value);
        } catch (SkippedDateException $e) {
            throw new ValidationException([
                'The date does not exist in the time zone {zone}.',
                'zone' => $e->getZone(),
            ]);
        } catch (InvalidDateException) {
            throw new ValidationException('Invalid date format.');
        }
    }

    /**
     * Parses the date that a rule compares with, given as its parameter.
     *
     * It can be relative (`now`, `today`, `tomorrow`, `+1 week`): it is read
     * from the clock of the parser. It cannot say a time zone of its own
     * (`today UTC`): the zone is the one of the parser.
     *
     * @param string $parameter The parameter, as it was written.
     * @return DateTimeImmutable
     * @throws ValidationException If the parameter is not a date.
     */
    protected function parseComparison(string $parameter): DateTimeImmutable
    {
        try {
            return $this->parser->parse($parameter);
        } catch (InvalidDateException) {
            throw new ValidationException([
                'Invalid parameter: {parameter}',
                'parameter' => $parameter,
            ]);
        }
    }
}
