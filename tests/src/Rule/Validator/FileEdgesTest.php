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

use Derafu\DataProcessor\Abstract\Rule\Validator\File\AbstractFileRule;
use Derafu\DataProcessor\Exception\ValidationException;
use Derafu\DataProcessor\Rule\Validator\File\FileRule;
use Derafu\DataProcessor\Rule\Validator\File\ImageRule;
use Derafu\DataProcessor\Rule\Validator\File\MimeTypeRule;
use Derafu\DataProcessor\ValueObject\FileInfo;
use Derafu\TestsDataProcessor\Rule\Validator\File\MemoryStream;
use Derafu\TestsDataProcessor\Rule\Validator\File\TestFileRule;
use Derafu\TestsDataProcessor\Rule\Validator\File\UploadedFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The edges of the rules of files: what is read of a file, and how.
 */
#[CoversClass(AbstractFileRule::class)]
#[CoversClass(FileRule::class)]
#[CoversClass(ImageRule::class)]
#[CoversClass(MimeTypeRule::class)]
#[UsesClass(FileInfo::class)]
final class FileEdgesTest extends TestCase
{
    private function image(): string
    {
        $content = file_get_contents(dirname(__DIR__, 3) . '/fixtures/files/image.png');
        $this->assertIsString($content);

        return $content;
    }

    private function rule(): TestFileRule
    {
        return new TestFileRule();
    }

    #[Test]
    public function shouldReadTheSizeOfAParameterThatIsTheNameAndTheValueOnly(): void
    {
        $rule = $this->rule();

        $this->assertSame(5, $rule->limits(['max_size=5'])['max']);
        $this->assertSame(2, $rule->limits(['min_size=2'])['min']);
        // What follows the first equal sign is the size: a size with another one is not valid.
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid size.');

        $rule->limits(['max_size=5=6']);
    }

    #[Test]
    public function shouldGiveTheSizeOfASizeThatTheSubclassesCanUse(): void
    {
        $this->assertSame(2000, $this->rule()->size('2K'));
    }

    #[Test]
    public function shouldGiveTheFilesOfANativeMultipleUploadAsAList(): void
    {
        $rule = $this->rule();
        $path = tempnam(sys_get_temp_dir(), 'fe');
        $this->assertIsString($path);
        file_put_contents($path, 'x');

        try {
            $files = $rule->files([
                'tmp_name' => ['first' => $path, 'second' => $path],
                'error' => ['first' => UPLOAD_ERR_OK, 'second' => UPLOAD_ERR_OK],
                'size' => ['first' => 1, 'second' => 1],
                'name' => ['first' => 'a.txt', 'second' => 'b.txt'],
            ]);
        } finally {
            unlink($path);
        }

        $this->assertSame([0, 1], array_keys($files));
        $this->assertSame('a.txt', $files[0]->name);
        $this->assertSame('b.txt', $files[1]->name);
    }

    #[Test]
    public function shouldTakeAListOfOneUploadedFileAsAList(): void
    {
        $files = $this->rule()->files([new UploadedFile('x', 1, UPLOAD_ERR_OK, 'a.txt')]);

        $this->assertCount(1, $files);
        $this->assertSame('a.txt', $files[0]->name);
    }

    #[Test]
    public function shouldReadASizeThatIsGivenAsADigitText(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'fe');
        $this->assertIsString($path);
        file_put_contents($path, '');

        try {
            // An empty file whose size is a text: it is the size 0 and not an unknown one.
            $this->expectException(ValidationException::class);
            $this->expectExceptionMessage('File is empty.');

            $this->rule()->files(['tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => '0'], 1, '1 byte');
        } finally {
            unlink($path);
        }
    }

    #[Test]
    public function shouldReadOnlyTheBytesThatItNeedsOfAStreamThatGivesLessThanWhatIsAsked(): void
    {
        // A stream that gives 7 bytes at a time: the start is exactly 1 MiB, and not a few more.
        $stream = new MemoryStream(str_repeat('a', 2 * 1048576), chunk: 7);

        $start = $this->rule()->start(new UploadedFile('', stream: $stream));

        $this->assertSame(1048576, strlen((string) $start));
    }

    #[Test]
    public function shouldLeaveTheStreamWhereItWasWhenItCannotBeRead(): void
    {
        $stream = new MemoryStream('content', failsOnRead: true);
        $stream->seek(3);

        $start = $this->rule()->start(new UploadedFile('', stream: $stream));

        $this->assertNull($start);
        $this->assertSame(3, $stream->tell());
    }

    #[Test]
    public function shouldHandleTheNoticeOfAFileThatIsTooShortInsteadOfLettingPhpReportIt(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'fe');
        $this->assertIsString($path);
        file_put_contents($path, 'x');
        error_clear_last();

        try {
            try {
                (new ImageRule())->validate(['tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => 1]);
                $this->fail('A file that is too short is not an image.');
            } catch (ValidationException $e) {
                $this->assertSame('File must be an image.', $e->getMessage());
            }
        } finally {
            unlink($path);
        }

        // A handler that gives false leaves the notice to PHP, which keeps it as the last error.
        $this->assertNull(error_get_last());
    }

    #[Test]
    public function shouldTakeAWholeTypeAsTheTypesThatStartWithItAndNothingElse(): void
    {
        $png = new UploadedFile($this->image(), 1, UPLOAD_ERR_OK, 'a.png');

        (new MimeTypeRule())->validate($png, ['image/*']);
        (new MimeTypeRule())->validate($png, ['ima/*', 'image/*']);
        $this->addToAssertionCount(2);

        // 'image/png' starts with 'ima' but not with 'ima/'.
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid file type image/png. Allowed types: ima/*.');

        (new MimeTypeRule())->validate($png, ['ima/*']);
    }
}
