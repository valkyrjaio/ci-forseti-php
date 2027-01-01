<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Checkout;

use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;

use function getenv;

final class CheckoutTest extends ForsetiTestCase
{
    public function testFromEnvironmentReadsTheProcessByDefault(): void
    {
        self::assertSame(getenv('VALKYRJA_VECTORS_PATH'), Checkout::fromEnvironment()->path);
    }

    public function testFromEnvironmentGivesTheSubclassThatCallsIt(): void
    {
        $checkout = new readonly class('') extends Checkout {
        };

        self::assertInstanceOf($checkout::class, $checkout::fromEnvironment());
    }
}
