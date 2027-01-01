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

use function array_is_list;
use function array_map;
use function is_array;
use function json_encode;
use function ksort;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_LINE_TERMINATORS;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const SORT_STRING;

class ValueText
{
    /**
     * Write a value of a JSON file as the text that a message shows.
     */
    public static function fromValue(mixed $value): string
    {
        return json_encode(
            static::sortKeys($value),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS
        );
    }

    /**
     * Put the keys of each map in the order of their code points.
     */
    protected static function sortKeys(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(static::sortKeys(...), $value);
        }

        ksort($value, SORT_STRING);

        // The sort can give the keys of a map the order of a list, and JSON then shows an array as a list.
        return (object) array_map(static::sortKeys(...), $value);
    }
}
