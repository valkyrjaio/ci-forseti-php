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
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Enum\Comparison;

use function get_object_vars;

final class VectorCaseTest extends ForsetiTestCase
{
    public function testWithInputGivesACopy(): void
    {
        $case = new VectorCase('a', 'sample', 1, null, 'SampleFirstException', false, 'The name is unknown.', Comparison::SUBSET, true);
        $new  = $case->withInput(2);

        self::assertSame(1, $case->input);
        self::assertSame(['input' => 2] + get_object_vars($case), ['input' => 2] + get_object_vars($new));
        self::assertSame(2, $new->input);
    }
}
