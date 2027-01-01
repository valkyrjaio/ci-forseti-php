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
use Valkyrja\Forseti\Support\ValueText;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

use function array_is_list;
use function array_key_exists;
use function fmod;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_string;

use const PHP_INT_MAX;
use const PHP_INT_MIN;

class VectorInput
{
    /**
     * Read a map.
     *
     * @return array<array-key, mixed>
     */
    public static function map(mixed $value): array
    {
        // An empty map and an empty list are one value in PHP
        if (is_array($value) && ($value === [] || ! array_is_list($value))) {
            return $value;
        }

        throw static::getDefect('a map', $value);
    }

    /**
     * Read a list.
     *
     * @return list<mixed>
     */
    public static function list(mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw static::getDefect('a list', $value);
        }

        return $value;
    }

    /**
     * Read a string.
     */
    public static function string(mixed $value): string
    {
        if (! is_string($value)) {
            throw static::getDefect('a string', $value);
        }

        return $value;
    }

    /**
     * Read a whole number.
     */
    public static function integer(mixed $value): int
    {
        // A cast of a number that no integer can hold gives another number
        if (is_float($value) && fmod($value, 1.0) === 0.0 && $value >= PHP_INT_MIN && $value < PHP_INT_MAX) {
            return (int) $value;
        }

        if (! is_int($value)) {
            throw static::getDefect('an integer', $value);
        }

        return $value;
    }

    /**
     * Read a number.
     */
    public static function number(mixed $value): int|float
    {
        if (! is_int($value) && ! is_float($value)) {
            throw static::getDefect('a number', $value);
        }

        return $value;
    }

    /**
     * Read a boolean.
     */
    public static function boolean(mixed $value): bool
    {
        if (! is_bool($value)) {
            throw static::getDefect('a boolean', $value);
        }

        return $value;
    }

    /**
     * Read a name, and get the value that the test maps to it.
     *
     * @template T
     *
     * @param array<array-key, T> $names The value of each canonical name
     *
     * @return T
     */
    public static function name(mixed $value, array $names): mixed
    {
        $name = static::string($value);

        if (! array_key_exists($name, $names)) {
            throw new VectorDefectException("The test maps nothing to the name `$name`");
        }

        return $names[$name];
    }

    /**
     * Read a value that can be null.
     *
     * @template T
     *
     * @param Closure(mixed): T $read Reads a value that is not null
     *
     * @return T|null
     */
    public static function optional(mixed $value, Closure $read): mixed
    {
        return $value === null ? null : $read($value);
    }

    /**
     * Get the throwable for a value of another type.
     *
     * @param string $type The type that the test reads
     */
    protected static function getDefect(string $type, mixed $value): VectorDefectException
    {
        return new VectorDefectException("The test reads $type, and the vector holds " . ValueText::fromValue($value));
    }
}
