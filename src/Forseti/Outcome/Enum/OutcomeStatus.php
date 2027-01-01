<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Outcome\Enum;

enum OutcomeStatus: string
{
    case PASS    = 'pass';
    case FAILURE = 'failure';
    case GAP     = 'gap';
    case DEFECT  = 'defect';
    case SKIP    = 'skip';
}
