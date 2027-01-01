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

use LogicException;

use function array_map;
use function exec;
use function getenv;
use function implode;
use function symlink;

/**
 * A git repository in a temporary directory, with a copy of a valid checkout that a test changes.
 */
final readonly class GitRepositoryFixture
{
    public TemporaryDirectoryFixture $directory;

    /** The root of the repository. */
    public string $root;

    /**
     * @param string $copy The directory of the copy, relative to the root
     */
    public function __construct(string $copy = '.')
    {
        $this->directory = new TemporaryDirectoryFixture();
        $this->root      = "{$this->directory->path}/repository";

        $this->run('mkdir', '-p', "$this->root/$copy");
        $this->run('cp', '-R', HarnessVectorFixture::getPath('checkouts/valid') . '/.', "$this->root/$copy");
    }

    public function initialize(): void
    {
        $this->git('init', '--quiet');
    }

    public function stage(): void
    {
        $this->git('add', '--all');
    }

    /**
     * Get an environment with which git reads no configuration of the user.
     *
     * @return array<string, string>
     */
    public function getEnvironment(): array
    {
        return ['PATH' => (string) getenv('PATH'), 'HOME' => $this->directory->path];
    }

    /**
     * Commit every file, and get the revision.
     */
    public function commit(string $message = 'Add the vectors'): string
    {
        $this->stage();
        $this->git('-c', 'user.name=Forseti', '-c', 'user.email=forseti@example.com', 'commit', '--quiet', '--allow-empty', '-m', $message);

        return $this->git('rev-parse', 'HEAD');
    }

    /**
     * Link to the root, and get the path of the link.
     */
    public function link(): string
    {
        $link = "{$this->directory->path}/link";

        symlink($this->root, $link);

        return $link;
    }

    private function git(string ...$arguments): string
    {
        // The environment is empty apart from the path, so no hook and no configuration of the user reaches the repository.
        return $this->run('env', '-i', 'PATH=' . getenv('PATH'), 'GIT_CONFIG_NOSYSTEM=1', 'git', '-C', $this->root, ...$arguments);
    }

    private function run(string ...$command): string
    {
        $line = implode(' ', array_map(escapeshellarg(...), $command));

        exec("$line 2>&1", $output, $code);

        if ($code !== 0) {
            throw new LogicException("`$line` failed: " . implode("\n", $output));
        }

        return implode("\n", $output);
    }
}
