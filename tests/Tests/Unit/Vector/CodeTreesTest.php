<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Vector;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use RuntimeException;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\Source\SampleErrorFixture;
use Valkyrja\Forseti\Tests\Fixtures\TemporaryDirectoryFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\CodeTrees;

use function dirname;
use function realpath;
use function symlink;

final class CodeTreesTest extends ForsetiTestCase
{
    private const string SOURCE = __DIR__ . '/../../Fixtures/Source';

    /**
     * @return array<string, array{source: string, tests: list<string>, raised: bool|null}>
     */
    public static function provideTrees(): array
    {
        return [
            'the source tree'      => ['source' => self::SOURCE, 'tests' => [__DIR__], 'raised' => false],
            'the second test tree' => ['source' => __DIR__, 'tests' => [__DIR__, self::SOURCE], 'raised' => true],
            'both trees'           => ['source' => self::SOURCE, 'tests' => [self::SOURCE], 'raised' => true],
            'no tree'              => ['source' => __DIR__ . '/../../../../.github/workflows', 'tests' => [], 'raised' => null],
        ];
    }

    /**
     * @param list<string> $tests
     */
    #[DataProvider('provideTrees')]
    public function testTheFirstFrameInATreeDecides(string $source, array $tests, bool|null $raised): void
    {
        self::assertSame($raised, new CodeTrees($source, $tests)->isRaisedByTests(SampleErrorFixture::get()));
    }

    public function testADirectoryThatDoesNotExistIsADefect(): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('Cannot read `' . __DIR__ . '/absent`: it is not a readable directory');

        new CodeTrees(self::SOURCE, [__DIR__ . '/absent'])->isRaisedByTests(new RuntimeException());
    }

    public function testADirectoryWhoseNameStartsTheSameIsAnotherTree(): void
    {
        $directory = new TemporaryDirectoryFixture();
        $directory->write('a/one.json', 1);
        $directory->write('ab/one.json', 1);
        $error = new RuntimeException();
        new ReflectionProperty($error, 'file')->setValue($error, realpath("$directory->path/ab") . '/one.php');

        try {
            self::assertNull(new CodeTrees("$directory->path/a", [])->isRaisedByTests($error));
        } finally {
            $directory->remove();
        }
    }

    public function testAFrameOfTheHarnessBelongsToNoTree(): void
    {
        $harness = dirname(__DIR__, 4) . '/src';
        $error   = new RuntimeException();
        new ReflectionProperty($error, 'file')->setValue($error, "$harness/Forseti/Vector/VectorLoader.php");

        self::assertNull(new CodeTrees($harness, [$harness])->isRaisedByTests($error));
    }

    public function testATreeCanBeASymbolicLink(): void
    {
        $directory = new TemporaryDirectoryFixture();
        symlink(self::SOURCE, "$directory->path/source");

        try {
            self::assertFalse(new CodeTrees("$directory->path/source", [])->isRaisedByTests(SampleErrorFixture::get()));
        } finally {
            $directory->remove();
        }
    }
}
