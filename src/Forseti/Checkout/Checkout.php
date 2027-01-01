<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Checkout;

use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Throwable\Exception\VectorFailureException;

use function array_filter;
use function array_map;
use function array_slice;
use function explode;
use function getenv;
use function is_dir;
use function proc_close;
use function proc_open;
use function realpath;
use function rtrim;
use function sort;
use function str_starts_with;
use function stream_get_contents;
use function substr;

use const ARRAY_FILTER_USE_KEY;
use const SORT_STRING;

readonly class Checkout
{
    public const string PATH_VARIABLE = 'VALKYRJA_VECTORS_PATH';

    /** The exit code that a shell gives for a command that does not start. */
    protected const int NOT_STARTED = 127;

    /**
     * @param string                     $path        The path of a Forseti checkout
     * @param array<string, string>|null $environment The environment that git gets, or null for the one of the process
     */
    public function __construct(
        public string $path,
        protected array|null $environment = null,
    ) {
    }

    /**
     * Create a checkout from the path that an environment holds.
     *
     * @param array<string, string>|null $environment The environment, or null for the one of the process
     */
    public static function fromEnvironment(array|null $environment = null): static
    {
        $path = ($environment ?? getenv())[self::PATH_VARIABLE] ?? '';

        if ($path === '' || ! is_dir($path . '/component')) {
            throw new VectorDefectException(
                'Set ' . self::PATH_VARIABLE . ' to the absolute path of a checkout of Forseti at the pinned revision'
            );
        }

        return new static($path, $environment);
    }

    /**
     * Get the revision of the checkout, or null when the path is not a git checkout of its own.
     */
    public function getRevision(): string|null
    {
        [$code, $topLevel] = $this->runGit(['rev-parse', '--show-toplevel']);

        // Git also answers inside a directory of another repository, and it then names that repository.
        if ($code !== self::NOT_STARTED && ($code !== 0 || realpath(rtrim($topLevel, "\n")) !== realpath($this->path))) {
            return null;
        }

        [$code, $revision] = $this->runGit(['rev-parse', '--verify', 'HEAD']);

        if ($code !== 0) {
            throw new VectorFailureException('Git cannot read the revision of the Forseti checkout');
        }

        return rtrim($revision, "\n");
    }

    /**
     * Get the path of each local change in the checkout, in order.
     *
     * @return list<string>
     */
    public function getChanges(): array
    {
        [$code, $status] = $this->runGit(['--no-optional-locks', 'status', '--porcelain', '-z', '--no-renames', '--untracked-files=all']);

        if ($code !== 0) {
            throw new VectorFailureException('Git cannot read the changes of the Forseti checkout');
        }

        // Each entry ends with a NUL, and it holds two letters and a space before the path.
        $changes = array_map(
            static fn (string $entry): string => substr($entry, 3),
            array_slice(explode("\0", $status), 0, -1)
        );
        sort($changes, SORT_STRING);

        return $changes;
    }

    /**
     * Run git in the checkout, and get its exit code and its output.
     *
     * @param list<string> $arguments
     *
     * @return array{int, string}
     */
    protected function runGit(array $arguments): array
    {
        // A git hook exports GIT_DIR, and git then reads the repository of the hook.
        $environment = array_filter(
            $this->environment ?? getenv(),
            static fn (string $name): bool => ! str_starts_with($name, 'GIT_'),
            ARRAY_FILTER_USE_KEY
        );

        $process = @proc_open(
            ['git', '-C', $this->path, ...$arguments],
            [['null'], ['pipe', 'w'], ['null']],
            $pipes,
            null,
            $environment
        );

        if ($process === false) {
            return [self::NOT_STARTED, ''];
        }

        $output = (string) stream_get_contents($pipes[1]);

        return [proc_close($process), $output];
    }
}
