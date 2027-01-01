<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Support\JsonFile;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

use function chmod;
use function file_put_contents;
use function is_readable;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class JsonFileTest extends ForsetiTestCase
{
    private string $path;

    /**
     * @return array<string, array{content: string, reason: string}>
     */
    public static function provideBrokenContents(): array
    {
        return [
            'no JSON'       => ['content' => '{', 'reason' => 'Syntax error'],
            'a list'        => ['content' => '[1]', 'reason' => 'it holds no map'],
            'an empty list' => ['content' => '[]', 'reason' => 'it holds no map'],
            'a string'      => ['content' => '"{"', 'reason' => 'it holds no map'],
            'null'          => ['content' => 'null', 'reason' => 'it holds no map'],
        ];
    }

    protected function setUp(): void
    {
        $this->path = (string) tempnam(sys_get_temp_dir(), 'forseti');
    }

    protected function tearDown(): void
    {
        unlink($this->path);
    }

    public function testAMap(): void
    {
        file_put_contents($this->path, "\n {\"a\": {\"b\": [1, 2.0]}}");

        self::assertSame(['a' => ['b' => [1, 2.0]]], JsonFile::readMap($this->path));
    }

    public function testAnEmptyMap(): void
    {
        file_put_contents($this->path, '{}');

        self::assertSame([], JsonFile::readMap($this->path));
    }

    #[DataProvider('provideBrokenContents')]
    public function testABrokenContent(string $content, string $reason): void
    {
        file_put_contents($this->path, $content);

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage("Cannot read `{$this->path}`: $reason");

        JsonFile::readMap($this->path);
    }

    public function testAFileWithNoReadPermission(): void
    {
        chmod($this->path, 0);

        if (is_readable($this->path)) {
            self::markTestSkipped('The user reads each file, such as root.');
        }

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage("Cannot read `{$this->path}`: it is not a readable file");

        JsonFile::readMap($this->path);
    }

    public function testAMissingFile(): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('Cannot read `/absent.json`: it is not a readable file');

        JsonFile::readMap('/absent.json');
    }
}
