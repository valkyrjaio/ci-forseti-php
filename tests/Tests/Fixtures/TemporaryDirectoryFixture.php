<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Fixtures;

use Valkyrja\Forseti\Support\TemporaryCopy;

use function dirname;
use function file_put_contents;
use function is_dir;
use function json_encode;
use function mkdir;
use function sys_get_temp_dir;
use function uniqid;

use const JSON_THROW_ON_ERROR;

/**
 * A directory that a test fills with JSON files.
 */
final readonly class TemporaryDirectoryFixture
{
    public string $path;

    public function __construct()
    {
        $this->path = sys_get_temp_dir() . '/forseti-' . uniqid('', true);

        mkdir($this->path);
    }

    /**
     * Write a value as JSON, and get the path of the file.
     */
    public function write(string $file, mixed $value): string
    {
        $path = "$this->path/$file";

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), recursive: true);
        }

        file_put_contents($path, json_encode($value, JSON_THROW_ON_ERROR));

        return $path;
    }

    public function remove(): void
    {
        TemporaryCopy::remove("$this->path/any");
    }
}
