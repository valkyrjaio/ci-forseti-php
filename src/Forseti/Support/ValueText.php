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

use function array_is_list;
use function array_map;
use function get_debug_type;
use function implode;
use function is_array;
use function is_finite;
use function is_float;
use function is_scalar;
use function json_encode;
use function ksort;

use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_LINE_TERMINATORS;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const SORT_STRING;

class ValueText
{
    /**
     * Write a value as the text that a message shows.
     */
    public static function fromValue(mixed $value): string
    {
        if ($value instanceof AnyOrderList) {
            $value = $value->elements;
        }

        if (is_array($value)) {
            return array_is_list($value) ? static::fromList($value) : static::fromMap($value);
        }

        if ($value !== null && (! is_scalar($value) || (is_float($value) && ! is_finite($value)))) {
            return '<' . get_debug_type($value) . '>';
        }

        return static::fromScalar($value);
    }

    /**
     * @param list<mixed> $list
     */
    protected static function fromList(array $list): string
    {
        return '[' . implode(',', array_map(static::fromValue(...), $list)) . ']';
    }

    /**
     * Write a map with its keys in the order of their code points.
     *
     * @param array<array-key, mixed> $map
     */
    protected static function fromMap(array $map): string
    {
        ksort($map, SORT_STRING);

        $entries = [];

        /** @var mixed $value */
        foreach ($map as $key => $value) {
            $entries[] = static::fromScalar((string) $key) . ':' . static::fromValue($value);
        }

        return '{' . implode(',', $entries) . '}';
    }

    protected static function fromScalar(string|int|float|bool|null $value): string
    {
        return json_encode(
            $value,
            JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS
        );
    }
}
