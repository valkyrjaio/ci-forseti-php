<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Vector\Data;

use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Vector\Data\AnyOrderList;

final class AnyOrderListTest extends ForsetiTestCase
{
    public function testItKeepsTheElementsInTheirOrder(): void
    {
        self::assertSame([2, 1], new AnyOrderList([2, 1])->elements);
    }
}
