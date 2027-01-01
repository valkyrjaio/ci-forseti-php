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
use Throwable;
use Valkyrja\Forseti\Tests\Fixtures\Source\SampleFirstExceptionFixture;
use Valkyrja\Forseti\Tests\Fixtures\Source\SampleSecondExceptionFixture;
use Valkyrja\Forseti\Vector\CodeTrees;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Enum\Comparison;
use Valkyrja\Forseti\Vector\VectorRunner;

use function get_debug_type;
use function preg_replace;

/**
 * Builds what the vectors of the runner describe for the sample component.
 */
final class SampleFixture
{
    /**
     * @param array{declared: bool, case: array{input?: mixed, expect?: mixed, throws?: string, message?: string, fails?: bool}, compare?: string, ...} $input
     */
    public static function getCase(array $input): VectorCase
    {
        return new VectorCase(
            id: 'sample-case',
            component: 'sample',
            input: $input['case']['input'] ?? null,
            expect: $input['case']['expect'] ?? null,
            throws: $input['case']['throws'] ?? null,
            fails: $input['case']['fails'] ?? false,
            message: $input['case']['message'] ?? null,
            compare: Comparison::from($input['compare'] ?? 'exact'),
            declared: $input['declared'],
        );
    }

    /**
     * Get a runner that knows a fixture by its name without the suffix.
     */
    public static function getRunner(CodeTrees $trees): VectorRunner
    {
        return new VectorRunner(
            $trees,
            static fn (Throwable $throwable): array => [(string) preg_replace('/(?:^.*\\\\)|(?:Fixture$)/', '', get_debug_type($throwable))]
        );
    }

    public static function getThrowable(string $name, string $message = ''): Throwable
    {
        return match ($name) {
            'SampleFirstException'  => new SampleFirstExceptionFixture($message),
            'SampleSecondException' => new SampleSecondExceptionFixture($message),
            default                 => throw new LogicException("Unknown throwable `$name`"),
        };
    }
}
