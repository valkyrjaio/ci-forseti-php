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
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\VectorInput;

final class ReadInputTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{input: array<string, mixed>, expect: array<string, mixed>}>
     */
    public static function provideCases(): array
    {
        return HarnessVectorFixture::provide('read-input');
    }

    /**
     * @param array{read: string, value: mixed, of?: string, names?: array<string, string>}   $input
     * @param array{status: string, result?: mixed, messageContains?: list<non-empty-string>} $expect
     */
    #[DataProvider('provideCases')]
    public function testVector(array $input, array $expect): void
    {
        try {
            $result = match ($input['read']) {
                'name'     => VectorInput::name($input['value'], $input['names'] ?? []),
                'optional' => VectorInput::optional(
                    $input['value'],
                    fn (mixed $value): mixed => $this->read($input['of'] ?? '', $value)
                ),
                default    => $this->read($input['read'], $input['value']),
            };
        } catch (VectorDefectException $exception) {
            self::assertSame('defect', $expect['status'], $exception->getMessage());

            foreach ($expect['messageContains'] ?? [] as $text) {
                self::assertStringContainsString($text, $exception->getMessage());
            }

            return;
        }

        self::assertSame('pass', $expect['status']);
        self::assertSame($expect['result'] ?? null, $result);
    }

    private function read(string $name, mixed $value): mixed
    {
        return match ($name) {
            'map'     => VectorInput::map($value),
            'list'    => VectorInput::list($value),
            'string'  => VectorInput::string($value),
            'integer' => VectorInput::integer($value),
            'number'  => VectorInput::number($value),
            'boolean' => VectorInput::boolean($value),
            default   => throw new LogicException("Unknown read `$name`"),
        };
    }
}
