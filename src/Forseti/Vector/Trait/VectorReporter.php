<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Vector\Trait;

use Closure;
use Valkyrja\Forseti\Outcome\Data\Outcome;
use Valkyrja\Forseti\Outcome\Enum\OutcomeStatus;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\VectorLoader;
use Valkyrja\Forseti\Vector\VectorRunner;

trait VectorReporter
{
    // The next three come from the test case of PHPUnit, which the package does not require

    abstract public static function assertTrue(mixed $condition, string $message = ''): void;

    abstract public static function fail(string $message = ''): never;

    abstract public static function markTestIncomplete(string $message = ''): never;

    /**
     * Get the cases of one operation as the rows of a data provider, with the id of each case as its name.
     *
     * @return array<string, array{case: VectorCase}>
     */
    protected static function provideVectors(string $operation): array
    {
        $rows = [];

        foreach (static::getVectorLoader()->getCases($operation) as $case) {
            $rows[$case->id] = ['case' => $case];
        }

        return $rows;
    }

    /**
     * Check one case against the code of the port.
     *
     * @param Closure(mixed): mixed $consumer Calls the code with the input, and gives the projected result
     */
    protected static function assertVector(VectorCase $case, Closure $consumer): void
    {
        static::assertOutcome(static::getVectorRunner()->check($case, $consumer));
    }

    /**
     * Report an outcome to the test framework.
     */
    protected static function assertOutcome(Outcome $outcome): void
    {
        if ($outcome->status === OutcomeStatus::PASS) {
            static::assertTrue(true);

            return;
        }

        if ($outcome->status === OutcomeStatus::GAP || $outcome->status === OutcomeStatus::SKIP) {
            static::markTestIncomplete($outcome->message);
        }

        static::fail($outcome->message);
    }

    /**
     * Get the loader that reads the cases.
     */
    abstract protected static function getVectorLoader(): VectorLoader;

    /**
     * Get the runner that checks the cases.
     */
    abstract protected static function getVectorRunner(): VectorRunner;
}
