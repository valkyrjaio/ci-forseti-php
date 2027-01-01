<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Vector;

use Throwable;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

use function array_any;
use function array_map;
use function dirname;
use function realpath;
use function str_starts_with;

use const DIRECTORY_SEPARATOR;

readonly class CodeTrees
{
    /** @var list<string> */
    protected array $source;

    /** @var list<string> */
    protected array $tests;

    /** @var list<string> */
    protected array $harness;

    /**
     * @param string       $source The directory that holds the code under test
     * @param list<string> $tests  The directories that hold the tests
     */
    public function __construct(string $source, array $tests)
    {
        $this->source  = $this->getPrefixes([$source]);
        $this->tests   = $this->getPrefixes($tests);
        $this->harness = $this->getPrefixes([dirname(__DIR__)]);
    }

    /**
     * Check whether the tests raised a throwable, or get null when no frame is in a tree.
     */
    public function isRaisedByTests(Throwable $throwable): bool|null
    {
        $files = [$throwable->getFile()];

        foreach ($throwable->getTrace() as $frame) {
            $files[] = $frame['file'] ?? '';
        }

        foreach ($files as $file) {
            if ($this->isIn($file, $this->harness)) {
                continue;
            }

            if ($this->isIn($file, $this->tests)) {
                return true;
            }

            if ($this->isIn($file, $this->source)) {
                return false;
            }
        }

        return null;
    }

    /**
     * @param list<string> $directories
     *
     * @return list<string>
     */
    protected function getPrefixes(array $directories): array
    {
        return array_map(static function (string $directory): string {
            // A frame names the real path of its file
            $path = realpath($directory);

            // A wrong directory could turn a defect of the test into a result of the port
            if ($path === false) {
                throw new VectorDefectException("Cannot read `$directory`: it is not a readable directory");
            }

            return $path . DIRECTORY_SEPARATOR;
        }, $directories);
    }

    /**
     * @param list<string> $prefixes
     */
    protected function isIn(string $file, array $prefixes): bool
    {
        return array_any($prefixes, static fn (string $prefix): bool => str_starts_with($file, $prefix));
    }
}
