<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Fixtures\Source;

use RuntimeException;

/**
 * The code of the sample component that raises a native error.
 */
final class SampleErrorFixture
{
    public static function get(): RuntimeException
    {
        return new RuntimeException('The source failed');
    }
}
