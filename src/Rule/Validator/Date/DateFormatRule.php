<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\DataProcessor\Rule\Validator\Date;

use Derafu\DataProcessor\Contract\RawParameterInterface;
use Derafu\DataProcessor\Contract\ValidatorRuleInterface;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\Date\Contract\DateParserInterface;
use Derafu\Date\Exception\InvalidDateException;
use Derafu\Date\Exception\SkippedDateException;
use Derafu\Date\Service\DateParser;

final class DateFormatRule implements ValidatorRuleInterface, RawParameterInterface
{
    /**
     * Reads the dates.
     */
    private readonly DateParserInterface $parser;

    /**
     * @param DateParserInterface|null $parser Reads the dates, in its time zone.
     * The one of the default zone of PHP if it is not given.
     */
    public function __construct(?DateParserInterface $parser = null)
    {
        $this->parser = $parser ?? new DateParser();
    }

    public function validate(mixed $value, array $parameters = []): void
    {
        if (!is_string($value)) {
            throw new ValidationException('Value must be a string.');
        }

        if (empty($parameters)) {
            throw new ValidationException('Date format must be specified.');
        }

        $format = $parameters[0];

        try {
            $date = $this->parser->parseStrict($value, $format);
        } catch (SkippedDateException $e) {
            throw new ValidationException([
                'The date does not exist in the time zone {zone}.',
                'zone' => $e->getZone(),
            ]);
        } catch (InvalidDateException) {
            $date = null;
        }

        if ($date === null || $date->format($format) !== $value) {
            throw new ValidationException([
                'Must match format {format}.',
                'format' => $format,
            ]);
        }
    }
}
