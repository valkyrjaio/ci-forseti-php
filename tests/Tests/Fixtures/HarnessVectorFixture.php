<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Fixtures;

use LogicException;

use function file_get_contents;
use function getenv;
use function json_decode;

use const JSON_THROW_ON_ERROR;

/**
 * Reads the vectors of the harness itself, with no class of the harness.
 */
final class HarnessVectorFixture
{
    /**
     * Get the path of a file or directory in `test-vector-harness/`.
     */
    public static function getPath(string $path): string
    {
        $checkout = getenv('VALKYRJA_VECTORS_PATH');

        if ($checkout === false || $checkout === '') {
            throw new LogicException('Set VALKYRJA_VECTORS_PATH to a checkout of Forseti at the revision that parity.json pins');
        }

        return "$checkout/test-vector-harness/$path";
    }

    /**
     * Get the cases of one vector file as data provider rows, keyed by the case id.
     *
     * @return array<string, array{input: array<string, mixed>, expect: array<string, mixed>}>
     */
    public static function provide(string $name): array
    {
        /** @var array{cases: list<array{id: string, input: array<string, mixed>, expect: array<string, mixed>}>} $file */
        $file = json_decode((string) file_get_contents(self::getPath("vectors/$name.json")), true, flags: JSON_THROW_ON_ERROR);
        $rows = [];

        foreach ($file['cases'] as $case) {
            $rows[$case['id']] = ['input' => $case['input'], 'expect' => $case['expect']];
        }

        return $rows;
    }
}
