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
use Valkyrja\Forseti\Vector\Factory\VectorStepFactory;

use function array_map;
use function get_object_vars;

final class VectorStepFactoryTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{steps: mixed, message: string}>
     */
    public static function provideDefects(): array
    {
        return [
            'a step with no call'         => ['steps' => [['call' => 'a'], ['args' => []]], 'message' => 'Step 1 has no `call`'],
            'a step with an unknown key'  => ['steps' => [['call' => 'a', 'argument' => 1]], 'message' => 'Step 0 holds the unknown key `argument`'],
            'a step that is no map'       => ['steps' => ['a'], 'message' => 'The test reads a map, and the vector holds "a"'],
            'an input that holds no list' => ['steps' => null, 'message' => 'The test reads a list, and the vector holds null'],
        ];
    }

    public function testEachKeyOfAStep(): void
    {
        $values = ['call' => 'a', 'args' => [1, null], 'on' => 'child', 'catches' => true];

        self::assertSame([$values], array_map(get_object_vars(...), VectorStepFactory::fromInput([$values], 'parent')));
    }

    public function testTheDefaultOfEachKey(): void
    {
        $step = VectorStepFactory::fromInput([['call' => 'a']], 'parent')[0];

        self::assertSame([], $step->args);
        self::assertSame('parent', $step->on);
        self::assertFalse($step->catches);
        self::assertNull(VectorStepFactory::fromInput([['call' => 'a']], null)[0]->on);
    }

    #[DataProvider('provideDefects')]
    public function testAnInputThatIsNotValid(mixed $steps, string $message): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage($message);

        VectorStepFactory::fromInput($steps, null);
    }
}
