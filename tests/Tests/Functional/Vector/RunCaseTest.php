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
use RuntimeException;
use Throwable;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\DoubleExceptionFixture;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Tests\Fixtures\Source\SampleErrorFixture;
use Valkyrja\Forseti\Tests\Fixtures\Source\SampleFirstExceptionFixture;
use Valkyrja\Forseti\Tests\Fixtures\Source\SampleSecondExceptionFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Throwable\Exception\VectorFailureException;
use Valkyrja\Forseti\Vector\CodeTrees;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Enum\Comparison;
use Valkyrja\Forseti\Vector\VectorRunner;

use function array_filter;
use function array_key_first;
use function basename;
use function dirname;
use function is_int;
use function is_string;
use function str_replace;

final class RunCaseTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{input: array<string, mixed>, expect: array<string, mixed>}>
     */
    public static function provideCases(): array
    {
        return array_filter(
            HarnessVectorFixture::provide('run-case'),
            static fn (array $row): bool => ($row['input']['requires'] ?? 'exceptions') === 'exceptions'
        );
    }

    /**
     * @param array{declared: bool, case: array{input?: mixed, expect?: mixed, throws?: string, message?: string, fails?: bool}, consumer: non-empty-array<string, mixed>, compare?: string, trees?: string} $input
     * @param array{status: string, messageContains: list<non-empty-string>}                                                                                                                                 $expect
     */
    #[DataProvider('provideCases')]
    public function testVector(array $input, array $expect): void
    {
        $case = new VectorCase(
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
        $runner = new VectorRunner(
            $this->getTrees($input['trees'] ?? 'two'),
            static fn (Throwable $throwable): array => [str_replace('Fixture', '', basename(str_replace('\\', '/', $throwable::class)))]
        );

        $outcome = $runner->check($case, fn (mixed $value): mixed => $this->consume($input['consumer'], $value));

        self::assertSame($expect['status'], $outcome->status->value, $outcome->message);

        foreach ($expect['messageContains'] as $text) {
            self::assertStringContainsString($text, $outcome->message);
        }
    }

    private function getTrees(string $trees): CodeTrees
    {
        $source = dirname(__DIR__, 2) . '/Fixtures/Source';

        return match ($trees) {
            'two'   => new CodeTrees($source, [__DIR__]),
            'one'   => new CodeTrees(__DIR__, [__DIR__]),
            'none'  => new CodeTrees(HarnessVectorFixture::getPath('vectors'), [HarnessVectorFixture::getPath('manifests')]),
            default => throw new LogicException("Unknown trees `$trees`"),
        };
    }

    /**
     * @param non-empty-array<string, mixed> $script
     */
    private function consume(array $script, mixed $input): mixed
    {
        $message = $script['message'] ?? '';
        unset($script['message']);

        $key   = array_key_first($script);
        $value = $script[$key] ?? null;
        $text  = is_string($value) ? $value : '';

        return match ($key) {
            'returns',
            'returnsIntegerKeys' => $value,
            'returnsInput'       => $input,
            'returnsDecimal'     => is_int($value) ? (float) $value : $value,
            'returnsAnyOrder'    => VectorRunner::anyOrder($value),
            'returnsAnyOrderIn'  => ['list' => VectorRunner::anyOrder($value)],
            'returnsObject'      => (object) ['value' => $value],
            'throws'             => throw $this->getSample($text, is_string($message) ? $message : ''),
            'throwsDouble'       => throw new DoubleExceptionFixture(),
            'nativeErrorIn'      => throw $this->getNativeError($text),
            'assertionFails'     => self::fail('The assertion failed'),
            'defect'             => throw new VectorDefectException($text),
            'unsupported'        => VectorRunner::unsupported($text),
            'wrapsDefect'        => throw new SampleFirstExceptionFixture(previous: new VectorDefectException($text)),
            'wrapsNativeErrorIn' => throw new SampleFirstExceptionFixture(previous: $this->getNativeError($text)),
            'wrapsUnsupported'   => throw new SampleFirstExceptionFixture(
                previous: new VectorFailureException("This port does not implement the operation: $text")
            ),
            default              => throw new LogicException("Unknown consumer `$key`"),
        };
    }

    private function getSample(string $name, string $message): SampleFirstExceptionFixture|SampleSecondExceptionFixture
    {
        return match ($name) {
            'SampleFirstException'  => new SampleFirstExceptionFixture($message),
            'SampleSecondException' => new SampleSecondExceptionFixture($message),
            default                 => throw new LogicException("Unknown throwable `$name`"),
        };
    }

    private function getNativeError(string $tree): RuntimeException
    {
        return match ($tree) {
            'test'   => new RuntimeException('The test failed'),
            'source' => SampleErrorFixture::get(),
            default  => throw new LogicException("Unknown tree `$tree`"),
        };
    }
}
