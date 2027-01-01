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

use Valkyrja\Forseti\Support\TemporaryCopy;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\TemporaryDirectoryFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

use function chmod;
use function dirname;
use function escapeshellarg;
use function exec;
use function fileperms;
use function getmypid;
use function mkdir;
use function symlink;
use function sys_get_temp_dir;
use function touch;
use function unlink;
use function var_export;

use const PHP_BINARY;

final class TemporaryCopyTest extends ForsetiTestCase
{
    public function testEachCopyHasADirectoryOfItsOwn(): void
    {
        $first  = TemporaryCopy::create(__FILE__, sys_get_temp_dir());
        $second = TemporaryCopy::create(__FILE__, sys_get_temp_dir());

        self::assertFileEquals(__FILE__, $first);
        self::assertFileEquals(__FILE__, $second);
        self::assertNotSame(dirname($first), dirname($second));
        self::assertSame(0o700, fileperms(dirname($first)) & 0o777);
    }

    public function testRemoveTakesTheDirectoryAndTheFilesBesideTheCopy(): void
    {
        $outside = new TemporaryDirectoryFixture();
        $kept    = $outside->write('kept.json', 1);

        $copy = TemporaryCopy::create(__FILE__, sys_get_temp_dir());

        touch(dirname($copy) . '/.beside');
        mkdir(dirname($copy) . '/nested');
        touch(dirname($copy) . '/nested/file');
        symlink($outside->path, dirname($copy) . '/link');

        TemporaryCopy::remove($copy);

        self::assertDirectoryDoesNotExist(dirname($copy));
        self::assertFileExists($kept);

        $outside->remove();
    }

    public function testTheProcessRemovesItsCopiesWhenItEnds(): void
    {
        $create = 'echo ' . TemporaryCopy::class . '::create(' . var_export(__FILE__, true) . ', sys_get_temp_dir()), PHP_EOL;';
        $code   = 'require ' . var_export(dirname(__DIR__, 4) . '/vendor/autoload.php', true) . ';' . $create . $create;

        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code), $output, $status);

        self::assertSame(0, $status);
        self::assertCount(2, $output);

        foreach ($output as $copy) {
            self::assertStringContainsString('/valkyrja-vector-', $copy);
            self::assertDirectoryDoesNotExist(dirname($copy));
        }
    }

    public function testRemoveTakesADirectoryWithNoPermissions(): void
    {
        $copy = TemporaryCopy::create(__FILE__, sys_get_temp_dir());

        mkdir(dirname($copy) . '/locked');
        touch(dirname($copy) . '/locked/file');
        chmod(dirname($copy) . '/locked', 0);
        chmod(dirname($copy), 0);

        TemporaryCopy::remove($copy);

        self::assertDirectoryDoesNotExist(dirname($copy));
    }

    public function testAnotherProcessKeepsTheCopy(): void
    {
        $copy = TemporaryCopy::create(__FILE__, sys_get_temp_dir());

        TemporaryCopy::removeAtExit($copy, getmypid() + 1);

        self::assertFileExists($copy);

        TemporaryCopy::removeAtExit($copy, getmypid());

        self::assertDirectoryDoesNotExist(dirname($copy));
    }

    public function testRemoveAcceptsACopyThatATestRemoved(): void
    {
        $copy = TemporaryCopy::create(__FILE__, sys_get_temp_dir());

        unlink($copy);

        TemporaryCopy::remove($copy);
        TemporaryCopy::remove($copy);

        self::assertDirectoryDoesNotExist(dirname($copy));
    }

    public function testAParentThatDoesNotExist(): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('Cannot create the directory `/absent/valkyrja-vector-');

        TemporaryCopy::create(__FILE__, '/absent');
    }

    public function testASourceThatIsNotAFile(): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('Cannot copy `' . __DIR__ . '` to `');

        TemporaryCopy::create(__DIR__, sys_get_temp_dir());
    }
}
