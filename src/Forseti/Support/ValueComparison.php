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

use Valkyrja\Forseti\Vector\Data\AnyOrderList;

use function array_combine;
use function array_intersect_key;
use function array_is_list;
use function array_key_exists;
use function array_keys;
use function array_map;
use function count;
use function is_array;
use function is_float;
use function is_int;

class ValueComparison
{
    /**
     * Check that a result has the value that a case expects.
     */
    public static function isEqual(mixed $expected, mixed $actual): bool
    {
        if ($actual instanceof AnyOrderList) {
            return static::isEqualInAnyOrder($expected, $actual->elements);
        }

        if (is_array($expected) && is_array($actual)) {
            return static::isEqualArray($expected, $actual);
        }

        if ((is_int($expected) && is_float($actual)) || (is_float($expected) && is_int($actual))) {
            return (float) $expected === (float) $actual;
        }

        return $expected === $actual;
    }

    /**
     * Drop each key of a result that the expected map does not list, in each map inside a map.
     */
    public static function getSubset(mixed $expected, mixed $actual): mixed
    {
        // A list and an empty map compare in full
        if (! is_array($expected) || ! is_array($actual) || array_is_list($expected) || array_is_list($actual)) {
            return $actual;
        }

        $keys = array_keys(array_intersect_key($actual, $expected));

        return array_combine($keys, array_map(
            static fn (int|string $key): mixed => static::getSubset($expected[$key], $actual[$key]),
            $keys
        ));
    }

    /**
     * @param array<array-key, mixed> $expected
     * @param array<array-key, mixed> $actual
     */
    protected static function isEqualArray(array $expected, array $actual): bool
    {
        // The order of the keys tells a list from a map, so two arrays with the same keys can still differ
        if (count($expected) !== count($actual) || array_is_list($expected) !== array_is_list($actual)) {
            return false;
        }

        /** @var mixed $value */
        foreach ($expected as $key => $value) {
            if (! array_key_exists($key, $actual) || ! static::isEqual($value, $actual[$key])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check that a list holds each expected element as often as the expected list does.
     *
     * Each expected element takes the first equal one, so a projection marks each list inside a marked list, or none.
     *
     * @param list<mixed> $actual
     */
    protected static function isEqualInAnyOrder(mixed $expected, array $actual): bool
    {
        if (! is_array($expected) || ! array_is_list($expected) || count($expected) !== count($actual)) {
            return false;
        }

        /** @var mixed $element */
        foreach ($expected as $element) {
            /** @var mixed $candidate */
            foreach ($actual as $key => $candidate) {
                if (static::isEqual($element, $candidate)) {
                    unset($actual[$key]);

                    continue 2;
                }
            }

            return false;
        }

        return true;
    }
}
