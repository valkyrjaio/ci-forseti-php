<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Support;

use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

use function array_diff;
use function basename;
use function bin2hex;
use function chmod;
use function copy;
use function dirname;
use function getmypid;
use function is_dir;
use function is_link;
use function mkdir;
use function random_bytes;
use function register_shutdown_function;
use function rmdir;
use function scandir;
use function unlink;

class TemporaryCopy
{
    /**
     * Copy a file to a new directory of its own, and remove the copy when the process ends.
     *
     * @param string $parent The directory that gets the new directory
     */
    public static function create(string $source, string $parent): string
    {
        $directory = $parent . '/valkyrja-vector-' . bin2hex(random_bytes(8));
        $target    = $directory . '/' . basename($source);

        if (! @mkdir($directory, 0o700)) {
            throw new VectorDefectException("Cannot create the directory `$directory`");
        }

        register_shutdown_function(static::removeAtExit(...), $target, getmypid());

        if (! @copy($source, $target)) {
            throw new VectorDefectException("Cannot copy `$source` to `$target`");
        }

        return $target;
    }

    /**
     * Remove a copy at the end of the process that made it.
     *
     * @param int|false $process The id of the process that made the copy
     */
    public static function removeAtExit(string $path, int|false $process): void
    {
        // A forked child inherits the shutdown functions of its parent, and the parent still uses the copy.
        if ($process === getmypid()) {
            static::remove($path);
        }
    }

    /**
     * Remove a copy, its directory, and everything in that directory.
     */
    public static function remove(string $path): void
    {
        static::removeDirectory(dirname($path));
    }

    protected static function removeDirectory(string $directory): void
    {
        // A test can take the permissions of a directory away, and a shutdown function must not fail.
        @chmod($directory, 0o700);

        $names = @scandir($directory);

        if ($names === false) {
            return;
        }

        foreach (array_diff($names, ['.', '..']) as $name) {
            $path = "$directory/$name";

            if (is_dir($path) && ! is_link($path)) {
                static::removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }
}
