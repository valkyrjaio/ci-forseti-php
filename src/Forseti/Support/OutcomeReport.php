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

use Closure;
use Valkyrja\Forseti\Outcome\Data\Outcome;
use Valkyrja\Forseti\Outcome\Enum\OutcomeStatus;

class OutcomeReport
{
    /**
     * Call the one function of a test framework that reports the status of an outcome.
     *
     * @param Closure(string): void $pass
     * @param Closure(string): void $incomplete
     * @param Closure(string): void $fail
     */
    public static function send(Outcome $outcome, Closure $pass, Closure $incomplete, Closure $fail): void
    {
        $report = match ($outcome->status) {
            OutcomeStatus::PASS                     => $pass,
            OutcomeStatus::GAP, OutcomeStatus::SKIP => $incomplete,
            default                                 => $fail,
        };

        $report($outcome->message);
    }
}
