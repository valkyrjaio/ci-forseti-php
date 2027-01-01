<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Valkyrja\Forseti\Support\ValueComparison;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Vector\Data\AnyOrderList;

final class ValueComparisonTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{expected: mixed, actual: mixed}>
     */
    public static function provideEqualValues(): array
    {
        return [
            'null'                          => ['expected' => null, 'actual' => null],
            'a string'                      => ['expected' => 'a', 'actual' => 'a'],
            'an integer and a float'        => ['expected' => 1, 'actual' => 1.0],
            'a float and an integer'        => ['expected' => 1.0, 'actual' => 1],
            'an integer in a list'          => ['expected' => [1], 'actual' => [1.0]],
            'an empty list'                 => ['expected' => [], 'actual' => []],
            'the keys in another order'     => ['expected' => ['a' => 1, 'b' => ['c' => 2, 'd' => 3]], 'actual' => ['b' => ['d' => 3, 'c' => 2], 'a' => 1]],
            'a marked list'                 => ['expected' => [1, 2, 1], 'actual' => new AnyOrderList([2, 1, 1])],
            'an empty marked list'          => ['expected' => [], 'actual' => new AnyOrderList([])],
            'a marked list in a marked one' => ['expected' => [[1, 2], [3]], 'actual' => new AnyOrderList([[3], new AnyOrderList([2, 1])])],
        ];
    }

    /**
     * @return array<string, array{expected: mixed, actual: mixed}>
     */
    public static function provideOtherValues(): array
    {
        return [
            'null and false'                   => ['expected' => null, 'actual' => false],
            'null and an empty list'           => ['expected' => null, 'actual' => []],
            'an empty list and null'           => ['expected' => [], 'actual' => null],
            'a number and its text'            => ['expected' => 1, 'actual' => '1'],
            'a number and a boolean'           => ['expected' => 1, 'actual' => true],
            'an integer and another float'     => ['expected' => 1, 'actual' => 1.5],
            'two floats'                       => ['expected' => 0.08, 'actual' => 0.09],
            'the order of a list'              => ['expected' => [1, 2], 'actual' => [2, 1]],
            'an extra element'                 => ['expected' => [1], 'actual' => [1, 2]],
            'an extra key'                     => ['expected' => ['a' => 1], 'actual' => ['a' => 1, 'b' => 2]],
            'another key'                      => ['expected' => ['a' => null], 'actual' => ['b' => null]],
            'a map and a list'                 => ['expected' => [1, 2], 'actual' => [1 => 2, 0 => 1]],
            'a map and an object'              => ['expected' => ['a' => 1], 'actual' => (object) ['a' => 1]],
            'an empty map and an object'       => ['expected' => [], 'actual' => new stdClass()],
            'a marked list and null'           => ['expected' => null, 'actual' => new AnyOrderList([])],
            'a marked list and a map'          => ['expected' => ['a' => 1], 'actual' => new AnyOrderList([1])],
            'a marked list with another count' => ['expected' => [1, 1, 2], 'actual' => new AnyOrderList([1, 2, 2])],
            'a marked list with more elements' => ['expected' => [1], 'actual' => new AnyOrderList([1, 1])],
        ];
    }

    /**
     * @return array<string, array{expected: mixed, actual: mixed, subset: mixed}>
     */
    public static function provideSubsets(): array
    {
        $object = new stdClass();

        return [
            'a key that the map does not list' => ['expected' => ['a' => ['b' => 1]], 'actual' => ['a' => ['b' => 2, 'c' => 3], 'd' => 4], 'subset' => ['a' => ['b' => 2]]],
            'a missing key'                    => ['expected' => ['a' => null, 'b' => 1], 'actual' => ['b' => null], 'subset' => ['b' => null]],
            'a list'                           => ['expected' => ['a' => [1]], 'actual' => ['a' => [1, 2]], 'subset' => ['a' => [1, 2]]],
            'a map inside a list'              => ['expected' => [['a' => 1]], 'actual' => [['a' => 1, 'b' => 2]], 'subset' => [['a' => 1, 'b' => 2]]],
            'an empty map'                     => ['expected' => ['a' => []], 'actual' => ['a' => ['b' => 1]], 'subset' => ['a' => ['b' => 1]]],
            'a list where a map is expected'   => ['expected' => ['1' => 2], 'actual' => [1, 2], 'subset' => [1, 2]],
            'a result that is no map'          => ['expected' => ['a' => 1], 'actual' => $object, 'subset' => $object],
        ];
    }

    #[DataProvider('provideEqualValues')]
    public function testEqualValues(mixed $expected, mixed $actual): void
    {
        self::assertTrue(ValueComparison::isEqual($expected, $actual));
    }

    #[DataProvider('provideOtherValues')]
    public function testOtherValues(mixed $expected, mixed $actual): void
    {
        self::assertFalse(ValueComparison::isEqual($expected, $actual));
    }

    #[DataProvider('provideSubsets')]
    public function testASubsetKeepsTheListedKeysOnly(mixed $expected, mixed $actual, mixed $subset): void
    {
        self::assertSame($subset, ValueComparison::getSubset($expected, $actual));
    }
}
