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

use Closure;
use PhpToken;
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Outcome\Data\Outcome;
use Valkyrja\Forseti\Outcome\Enum\OutcomeStatus;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Throwable\Exception\VectorFailureException;

use function array_diff;
use function array_filter;
use function array_unique;
use function array_values;
use function file_get_contents;
use function getenv;
use function implode;
use function in_array;
use function is_dir;
use function rtrim;
use function scandir;
use function sort;
use function str_ends_with;
use function substr;

use const SORT_STRING;
use const T_CONSTANT_ENCAPSED_STRING;

readonly class VectorParity
{
    /**
     * The method of the loader and the method of the reporter that take an operation.
     *
     * @var list<string>
     */
    protected const array CONSUMER_METHODS = ['getCases', 'provideVectors'];

    protected VectorLoader $loader;

    /**
     * @param array<string, string>|null $environment The environment, or null for the one of the process
     */
    public function __construct(
        protected Checkout $checkout,
        protected Manifest $manifest,
        protected array|null $environment = null,
    ) {
        $this->loader = new VectorLoader($checkout, $manifest);
    }

    /**
     * Check that the checkout is at the revision that the manifest pins, with no local change.
     */
    public function pinnedRevision(): Outcome
    {
        return $this->getOutcome(
            fn (): Outcome => $this->comparePinnedRevision($this->manifest->getPinnedRevision(), $this->checkout->getRevision())
        );
    }

    /**
     * Check that Forseti has vectors for each component that the manifest declares.
     */
    public function knownComponents(): Outcome
    {
        return $this->getOutcome(
            fn (): Outcome => $this->getOutcomeOfMissing(
                'No vectors exist for the components: ',
                array_diff($this->manifest->getDeclaredComponents(), $this->loader->getKnownComponents())
            )
        );
    }

    /**
     * Check that a vector file names each adapter that the manifest declares.
     */
    public function knownAdapters(): Outcome
    {
        return $this->getOutcome(
            fn (): Outcome => $this->getOutcomeOfMissing(
                'No vectors exist for the adapters: ',
                $this->loader->getUnknownAdapters()
            )
        );
    }

    /**
     * Check that the tests consume each operation of a component.
     *
     * @param list<string> $consumed The operations that the tests consume
     */
    public function consumers(string $component, array $consumed): Outcome
    {
        return $this->getOutcome(function () use ($component, $consumed): Outcome {
            $outcome = $this->getOutcomeOfMissing(
                'No test consumes: ',
                array_diff($this->loader->getOperations($component), $consumed)
            );

            if (in_array($component, $this->manifest->getDeclaredComponents(), true)) {
                return $outcome;
            }

            return new Outcome(
                OutcomeStatus::GAP,
                rtrim("Gap: parity.json does not declare the component `$component`. $outcome->message")
            );
        });
    }

    /**
     * Get the operations that the PHP files of a test tree take from the loader or the reporter, in order.
     *
     * @return list<string>
     */
    public function getConsumedOperations(string $directory): array
    {
        $operations = [];

        foreach ($this->getSourceFiles($directory) as $file) {
            $source = @file_get_contents($file);

            if ($source === false) {
                throw new VectorDefectException("Cannot read `$file`: it is not a readable file");
            }

            $operations = [...$operations, ...$this->getOperationsOfSource($source)];
        }

        $operations = array_unique($operations);

        sort($operations, SORT_STRING);

        return $operations;
    }

    /**
     * Get the path of each PHP file under a directory.
     *
     * @return list<string>
     */
    protected function getSourceFiles(string $directory): array
    {
        $names = @scandir($directory);

        if ($names === false) {
            throw new VectorDefectException("Cannot read `$directory`: it is not a readable directory");
        }

        $files = [];

        foreach (array_diff($names, ['.', '..']) as $name) {
            $path  = "$directory/$name";
            $files = match (true) {
                is_dir($path)                => [...$files, ...$this->getSourceFiles($path)],
                str_ends_with($name, '.php') => [...$files, $path],
                default                      => $files,
            };
        }

        return $files;
    }

    /**
     * Get each literal string that is the whole first argument of a call to a consumer method.
     *
     * @return list<string>
     */
    protected function getOperationsOfSource(string $source): array
    {
        $tokens     = array_values(array_filter(
            PhpToken::tokenize($source),
            static fn (PhpToken $token): bool => ! $token->isIgnorable()
        ));
        $operations = [];

        foreach ($tokens as $index => $token) {
            if (! $token->is(static::CONSUMER_METHODS) || ($tokens[$index + 1] ?? null)?->text !== '(') {
                continue;
            }

            $argument = $tokens[$index + 2] ?? null;

            // A string with an operator behind it is only a part of the operation
            if ($argument?->is(T_CONSTANT_ENCAPSED_STRING) === true && ($tokens[$index + 3] ?? null)?->is([',', ')']) === true) {
                $operations[] = substr($argument->text, 1, -1);
            }
        }

        return $operations;
    }

    /**
     * Run a check, and turn a throwable of the harness into its outcome.
     *
     * @param Closure(): Outcome $check
     */
    protected function getOutcome(Closure $check): Outcome
    {
        try {
            return $check();
        } catch (VectorDefectException $exception) {
            return new Outcome(OutcomeStatus::DEFECT, $exception->getMessage());
        } catch (VectorFailureException $exception) {
            return new Outcome(OutcomeStatus::FAILURE, $exception->getMessage());
        }
    }

    /**
     * Get a failure that lists the missing names in order, or a pass when no name is missing.
     *
     * @param array<array-key, string> $missing
     */
    protected function getOutcomeOfMissing(string $message, array $missing): Outcome
    {
        sort($missing, SORT_STRING);

        return $missing === []
            ? new Outcome(OutcomeStatus::PASS)
            : new Outcome(OutcomeStatus::FAILURE, $message . implode(', ', $missing));
    }

    protected function comparePinnedRevision(string $pinned, string|null $revision): Outcome
    {
        if ($revision === null) {
            return new Outcome(
                $this->isContinuousIntegration() ? OutcomeStatus::FAILURE : OutcomeStatus::SKIP,
                'The Forseti checkout is not a git checkout of its own, so its revision is unknown'
            );
        }

        if ($revision !== $pinned) {
            return new Outcome(
                OutcomeStatus::FAILURE,
                "The Forseti checkout is at $revision, and parity.json pins $pinned"
            );
        }

        $changes = $this->checkout->getChanges();

        return $changes === []
            ? new Outcome(OutcomeStatus::PASS)
            : new Outcome(OutcomeStatus::FAILURE, 'The Forseti checkout has local changes: ' . implode(', ', $changes));
    }

    protected function isContinuousIntegration(): bool
    {
        return (($this->environment ?? getenv())['CI'] ?? '') !== '';
    }
}
