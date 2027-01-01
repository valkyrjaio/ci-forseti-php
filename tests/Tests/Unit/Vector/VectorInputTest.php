<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Vector;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\VectorInput;

use const PHP_INT_MIN;

final class VectorInputTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{value: float}>
     */
    public static function provideNumbersThatNoIntegerHolds(): array
    {
        return [
            'a large number'          => ['value' => 1e300],
            'a large negative number' => ['value' => -1e300],
            'one above the largest'   => ['value' => 9223372036854775808.0],
        ];
    }

    #[DataProvider('provideNumbersThatNoIntegerHolds')]
    public function testANumberThatNoIntegerHoldsIsADefect(float $value): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('The test reads an integer');

        VectorInput::integer($value);
    }

    public function testAValueThatIsNoArrayIsNoList(): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('The test reads a list, and the vector holds null');

        VectorInput::list(null);
    }

    public function testAnIntegerKeepsItsValue(): void
    {
        self::assertSame(-3, VectorInput::integer(-3.0));
        self::assertSame(PHP_INT_MIN, VectorInput::integer(-9223372036854775808.0));
        self::assertSame(9007199254740993, VectorInput::integer(9007199254740993));
    }

    public function testANameCanMapToNull(): void
    {
        self::assertNull(VectorInput::name('NONE', ['NONE' => null]));
    }

    public function testTheReadOfAnOptionalValueDoesNotRunForNull(): void
    {
        self::assertNull(VectorInput::optional(null, static fn (): never => self::fail('The read ran for null')));
    }
}
