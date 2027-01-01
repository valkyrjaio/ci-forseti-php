<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Functional\Checkout;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

final class FromEnvironmentTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{input: array<string, mixed>, expect: array<string, mixed>}>
     */
    public static function provideCases(): array
    {
        return HarnessVectorFixture::provide('from-environment');
    }

    /**
     * @param array{path: string|null}                                       $input
     * @param array{status: string, messageContains: list<non-empty-string>} $expect
     */
    #[DataProvider('provideCases')]
    public function testVector(array $input, array $expect): void
    {
        $path = match ($input['path']) {
            null, '' => $input['path'],
            default  => HarnessVectorFixture::getPath($input['path']),
        };

        try {
            $checkout = Checkout::fromEnvironment($path === null ? [] : ['VALKYRJA_VECTORS_PATH' => $path]);
        } catch (VectorDefectException $exception) {
            self::assertSame('defect', $expect['status'], $exception->getMessage());

            foreach ($expect['messageContains'] as $text) {
                self::assertStringContainsString($text, $exception->getMessage());
            }

            return;
        }

        self::assertSame('pass', $expect['status']);
        self::assertSame($path, $checkout->path);
    }
}
