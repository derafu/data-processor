<?php

declare(strict_types=1);

/**
 * Derafu: Data Processor - Four-Phase Data Processing Library.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsDataProcessor\Rule\Validator\File;

use Derafu\DataProcessor\Abstract\Rule\Validator\File\AbstractFileRule;
use Derafu\DataProcessor\ValueObject\FileInfo;
use Psr\Http\Message\UploadedFileInterface;

/**
 * A rule of files for the tests that gives what the protected methods of its base
 * do: the base is where the files are read, and it is not a rule by itself.
 */
final class TestFileRule extends AbstractFileRule
{
    public function validate(mixed $value, array $parameters = []): void
    {
        $this->validateFileArray($value);
    }

    /**
     * @param list<string> $parameters
     * @return array{min: int, minText: string, max: int|null, maxText: string|null}
     */
    public function limits(array $parameters): array
    {
        return $this->sizeLimitsOf($parameters);
    }

    /**
     * @return list<FileInfo>
     */
    public function files(mixed $value, int $minSize = 0, string $minText = '0'): array
    {
        return $this->validateFileArray($value, $minSize, $minText);
    }

    public function start(UploadedFileInterface $upload): ?string
    {
        return $this->startOf($upload);
    }

    public function size(string $size): int
    {
        return $this->parseSize($size);
    }
}
