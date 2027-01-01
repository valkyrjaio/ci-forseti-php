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

use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Outcome\Enum\OutcomeStatus;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Vector\VectorParity;

use function getenv;
use function putenv;
use function sys_get_temp_dir;

final class VectorParityTest extends ForsetiTestCase
{
    public function testABrokenManifestIsADefectForAPlainCopyToo(): void
    {
        $outcome = new VectorParity(
            new Checkout(sys_get_temp_dir()),
            new Manifest(HarnessVectorFixture::getPath('manifests/no-pin.json')),
            []
        )->pinnedRevision();

        self::assertSame(OutcomeStatus::DEFECT, $outcome->status);
        self::assertSame('parity.json is not valid: `vectors` must be a full commit SHA', $outcome->message);
    }

    public function testTheProcessSaysWhetherTheCheckRunsInContinuousIntegration(): void
    {
        $previous = getenv('CI');
        $parity   = new VectorParity(
            new Checkout(sys_get_temp_dir()),
            new Manifest(HarnessVectorFixture::getPath('manifests/declared.json'))
        );

        try {
            putenv('CI=true');
            self::assertSame(OutcomeStatus::FAILURE, $parity->pinnedRevision()->status);

            putenv('CI');
            self::assertSame(OutcomeStatus::SKIP, $parity->pinnedRevision()->status);
        } finally {
            putenv($previous === false ? 'CI' : "CI=$previous");
        }
    }
}
