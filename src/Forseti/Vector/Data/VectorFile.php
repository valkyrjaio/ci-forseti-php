<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Vector\Data;

readonly class VectorFile
{
    /**
     * @param string|null      $adapter The adapter that the file needs, or null for a file of every port
     * @param list<VectorCase> $cases   The cases, each fixture reference in an input left as it is
     */
    public function __construct(
        public string|null $adapter,
        public array $cases,
    ) {
    }
}
