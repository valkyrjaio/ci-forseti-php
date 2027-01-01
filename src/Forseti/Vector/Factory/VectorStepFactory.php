<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Vector\Factory;

use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\Data\VectorStep;
use Valkyrja\Forseti\Vector\VectorInput;

use function array_diff_key;
use function array_flip;
use function array_key_first;
use function array_keys;
use function array_map;

class VectorStepFactory
{
    /** @var list<string> */
    protected const array KEYS = ['call', 'args', 'on', 'catches'];

    /**
     * Create the steps of an input.
     *
     * @param string|null $on The object of a step that names none
     *
     * @return list<VectorStep>
     */
    public static function fromInput(mixed $steps, string|null $on): array
    {
        $steps = VectorInput::list($steps);

        return array_map(
            static fn (mixed $step, int $index): VectorStep => static::fromStep($step, $index, $on),
            $steps,
            array_keys($steps)
        );
    }

    protected static function fromStep(mixed $step, int $index, string|null $on): VectorStep
    {
        $step    = VectorInput::map($step);
        $unknown = array_key_first(array_diff_key($step, array_flip(static::KEYS)));

        if ($unknown !== null) {
            throw new VectorDefectException("Step $index holds the unknown key `$unknown`");
        }

        return new VectorStep(
            VectorInput::optional($step['call'] ?? null, VectorInput::string(...))
                ?? throw new VectorDefectException("Step $index has no `call`"),
            VectorInput::list($step['args'] ?? []),
            VectorInput::optional($step['on'] ?? $on, VectorInput::string(...)),
            VectorInput::boolean($step['catches'] ?? false)
        );
    }
}
