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

use Valkyrja\Forseti\Vector\Enum\Comparison;

class VectorCase
{
    /**
     * @param mixed       $expect   The expected result, when `throws` is null and `fails` is false
     * @param string|null $throws   The shared name of the expected throwable
     * @param string|null $message  The message of the throwable that `throws` names
     * @param bool        $declared Whether the manifest declares the component
     */
    public function __construct(
        public readonly string $id,
        public readonly string $component,
        public protected(set) mixed $input,
        public readonly mixed $expect,
        public readonly string|null $throws,
        public readonly bool $fails,
        public readonly string|null $message,
        public readonly Comparison $compare,
        public readonly bool $declared,
    ) {
    }

    /**
     * Create a copy with another input.
     */
    public function withInput(mixed $input): static
    {
        $new = clone $this;

        $new->input = $input;

        return $new;
    }
}
