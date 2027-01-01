<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Vector\Factory;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\Enum\Comparison;
use Valkyrja\Forseti\Vector\Factory\VectorFileFactory;

use function array_keys;

final class VectorFileFactoryTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{map: array<string, mixed>, reason: string}>
     */
    public static function provideInvalidMaps(): array
    {
        $case = ['id' => 'a', 'expect' => 1];

        return [
            'no operation'                              => ['map' => ['cases' => [$case]], 'reason' => 'it names the operation ``'],
            'a null compare'                            => ['map' => ['operation' => 'a.b', 'compare' => null, 'cases' => [$case]], 'reason' => '`compare` must be `subset`'],
            'a null adapter'                            => ['map' => ['operation' => 'a.b', 'adapter' => null, 'cases' => [$case]], 'reason' => '`adapter` must be a string'],
            'cases that are no list'                    => ['map' => ['operation' => 'a.b', 'cases' => 'a'], 'reason' => 'it holds no cases'],
            'a map of cases'                            => ['map' => ['operation' => 'a.b', 'cases' => ['a' => $case]], 'reason' => 'it holds no cases'],
            'the adapter before the cases'              => ['map' => ['operation' => 'a.b', 'adapter' => 1], 'reason' => '`adapter` must be a string'],
            'an unknown case key before the outcome'    => ['map' => ['operation' => 'a.b', 'cases' => [['id' => 'a', 'throw' => 'b']]], 'reason' => 'the case `a` holds the unknown key `throw`'],
            'an unknown key before the operation'       => ['map' => ['case' => 1], 'reason' => 'it holds the unknown key `case`'],
            'the operation before the compare'          => ['map' => ['operation' => 'b', 'compare' => 1], 'reason' => 'it names the operation `b`'],
            'the compare before the adapter'            => ['map' => ['operation' => 'a.b', 'compare' => 1, 'adapter' => 1], 'reason' => '`compare` must be `subset`'],
            'a repeated id before the keys of the case' => ['map' => ['operation' => 'a.b', 'cases' => [$case, ['id' => 'a', 'throw' => 'b']]], 'reason' => 'the id `a` appears twice'],
            'an empty id'                               => ['map' => ['operation' => 'a.b', 'cases' => [$case, ['id' => ''] + $case]], 'reason' => 'case 1 has no id'],
            'an id that is no string'                   => ['map' => ['operation' => 'a.b', 'cases' => [['id' => 1] + $case]], 'reason' => 'case 0 has no id'],
            'an id of digits twice'                     => ['map' => ['operation' => 'a.b', 'cases' => [['id' => '1'] + $case, ['id' => '1'] + $case]], 'reason' => 'the id `1` appears twice'],
            'the first case before the id'              => ['map' => ['operation' => 'a.b', 'cases' => [['id' => 'a'], []]], 'reason' => 'the case `a` must hold one of `expect`, `throws` and `fails`'],
        ];
    }

    public function testAFileOfEveryPort(): void
    {
        $file = VectorFileFactory::fromMap('a.b.c', ['operation' => 'a.b.c', 'returns' => 'any', 'cases' => [['id' => '1', 'expect' => null], ['id' => 'b', 'fails' => true]]], true);

        self::assertNull($file->adapter);
        self::assertSame([0, 1], array_keys($file->cases));
        self::assertSame('1', $file->cases[0]->id);
        self::assertSame('a', $file->cases[0]->component);
        self::assertSame(Comparison::EXACT, $file->cases[0]->compare);
        self::assertTrue($file->cases[0]->declared);
        self::assertTrue($file->cases[1]->fails);
    }

    /**
     * @param array<string, mixed> $map
     */
    #[DataProvider('provideInvalidMaps')]
    public function testAnInvalidMap(array $map, string $reason): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage("The vector file of the operation `a.b` is not valid: $reason");

        VectorFileFactory::fromMap('a.b', $map, true);
    }
}
