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

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\VectorLoader;

use function array_keys;
use function array_map;
use function basename;
use function is_array;

final class LoadCasesTest extends ForsetiTestCase
{
    /** @var list<string> */
    private array $copies = [];

    /**
     * @return array<string, array{input: array<string, mixed>, expect: array<string, mixed>}>
     */
    public static function provideCases(): array
    {
        return HarnessVectorFixture::provide('load-cases');
    }

    /**
     * @param array{checkout: string, manifest: string, operation: string}                                        $input
     * @param array{status: string, cases?: list<array<string, mixed>>, messageContains?: list<non-empty-string>} $expect
     */
    #[DataProvider('provideCases')]
    public function testVector(array $input, array $expect): void
    {
        $checkout = HarnessVectorFixture::getPath("checkouts/{$input['checkout']}");
        $loader   = new VectorLoader(
            new Checkout($checkout),
            new Manifest(HarnessVectorFixture::getPath("manifests/{$input['manifest']}.json"))
        );

        try {
            $cases = $loader->getCases($input['operation']);
        } catch (VectorDefectException $exception) {
            self::assertSame('defect', $expect['status'], $exception->getMessage());

            foreach ($expect['messageContains'] ?? [] as $text) {
                self::assertStringContainsString($text, $exception->getMessage());
            }

            return;
        }

        self::assertSame('pass', $expect['status']);

        $expected = $expect['cases'] ?? [];

        foreach ($cases as $index => $case) {
            $expected[$index]['input'] = $this->replaceCopies(
                $expected[$index]['input'] ?? null,
                $case->input,
                "$checkout/component/{$case->component}/fixtures"
            );
        }

        self::assertSame($expected, array_map($this->project(...), $cases));
    }

    /**
     * Replace each `copyOf` of an expected input with the path of the copy, after a check of the copy.
     */
    private function replaceCopies(mixed $expected, mixed $actual, string $fixtures): mixed
    {
        if (! is_array($expected)) {
            return $expected;
        }

        if (array_keys($expected) !== ['copyOf']) {
            foreach ($expected as $key => $value) {
                $expected[$key] = $this->replaceCopies($value, is_array($actual) ? $actual[$key] ?? null : null, $fixtures);
            }

            return $expected;
        }

        self::assertIsString($expected['copyOf']);
        self::assertIsString($actual);

        $source = "$fixtures/{$expected['copyOf']}";

        self::assertFileEquals($source, $actual);
        self::assertSame(basename($source), basename($actual));
        self::assertNotSame($source, $actual);
        self::assertNotContains($actual, $this->copies);

        $this->copies[] = $actual;

        return $actual;
    }

    /**
     * @return array<string, mixed>
     */
    private function project(VectorCase $case): array
    {
        $outcome = match (true) {
            $case->fails            => ['fails' => true],
            $case->throws === null  => ['expect' => $case->expect],
            $case->message === null => ['throws' => $case->throws],
            default                 => ['throws' => $case->throws, 'message' => $case->message],
        };

        return ['id' => $case->id, 'component' => $case->component, 'input' => $case->input]
            + $outcome
            + ['compare' => $case->compare->value, 'declared' => $case->declared];
    }
}
