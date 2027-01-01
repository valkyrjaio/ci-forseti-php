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

use function file_get_contents;
use function is_array;
use function is_file;
use function is_readable;
use function json_decode;
use function json_last_error;
use function json_last_error_msg;
use function ltrim;
use function str_starts_with;

use const JSON_ERROR_NONE;

class JsonFile
{
    /**
     * Read a file that holds one JSON map.
     *
     * @return array<array-key, mixed>
     */
    public static function readMap(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new VectorDefectException("Cannot read `$path`: it is not a readable file");
        }

        // A read that still fails gives an empty text, which is no JSON.
        $content = (string) file_get_contents($path);
        /** @var mixed $data */
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new VectorDefectException("Cannot read `$path`: " . json_last_error_msg());
        }

        // The decoded array of an empty map equals the one of an empty list, so the text decides.
        if (! is_array($data) || ! str_starts_with(ltrim($content), '{')) {
            throw new VectorDefectException("Cannot read `$path`: it holds no map");
        }

        return $data;
    }
}
