<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Constant;

use Valkyrja\Forseti\Constant\ForsetiInfo;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;

final class ForsetiInfoTest extends ForsetiTestCase
{
    public function testVersionHasTheVersionFormat(): void
    {
        // The release rewrites the value, and $ would also match before a line break at the end.
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+(-RC\d+)?\z/', ForsetiInfo::VERSION);
    }

    public function testVersionBuildDateTimeHasTheBuildDateTimeFormat(): void
    {
        self::assertMatchesRegularExpression(
            '/^[A-Z][a-z]+ \d{1,2} \d{4} \d{2}:\d{2}:\d{2} MST\z/',
            ForsetiInfo::VERSION_BUILD_DATE_TIME
        );
    }
}
