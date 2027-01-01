<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Functional\Vector;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Vector\VectorParity;

final class ParityTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{input: array<string, mixed>, expect: array<string, mixed>}>
     */
    public static function provideCases(): array
    {
        return HarnessVectorFixture::provide('parity');
    }

    /**
     * @param array{check: string, checkout: string, manifest: string, component?: string, consumed?: list<string>} $input
     * @param array{status: string, messageContains: list<non-empty-string>}                                        $expect
     */
    #[DataProvider('provideCases')]
    public function testVector(array $input, array $expect): void
    {
        $parity = new VectorParity(
            new Checkout(HarnessVectorFixture::getPath("checkouts/{$input['checkout']}")),
            new Manifest(HarnessVectorFixture::getPath("manifests/{$input['manifest']}.json"))
        );

        $outcome = match ($input['check']) {
            'known-components' => $parity->knownComponents(),
            'known-adapters'   => $parity->knownAdapters(),
            'consumers'        => $parity->consumers($input['component'] ?? '', $input['consumed'] ?? []),
            default            => throw new LogicException("Unknown check `{$input['check']}`"),
        };

        self::assertSame($expect['status'], $outcome->status->value, $outcome->message);

        foreach ($expect['messageContains'] as $text) {
            self::assertStringContainsString($text, $outcome->message);
        }
    }
}
