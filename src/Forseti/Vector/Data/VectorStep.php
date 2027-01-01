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

readonly class VectorStep
{
    /**
     * @param list<mixed> $args
     * @param string|null $on      The name of the object that the step runs on
     * @param bool        $catches Whether the result of the step is the name of the throwable
     */
    public function __construct(
        public string $call,
        public array $args = [],
        public string|null $on = null,
        public bool $catches = false,
    ) {
    }
}
