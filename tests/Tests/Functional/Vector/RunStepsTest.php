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
use RuntimeException;
use stdClass;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Tests\Fixtures\SampleFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\CodeTrees;
use Valkyrja\Forseti\Vector\Data\VectorStep;
use Valkyrja\Forseti\Vector\VectorInput;
use Valkyrja\Forseti\Vector\VectorRunner;

use function dirname;

final class RunStepsTest extends ForsetiTestCase
{
    private VectorRunner $runner;

    /** @var array<string, int> */
    private array $totals = [];

    /** @var array<string, stdClass> */
    private array $objects = [];

    /**
     * @return array<string, array{input: array<string, mixed>, expect: array<string, mixed>}>
     */
    public static function provideCases(): array
    {
        return HarnessVectorFixture::provide('run-steps');
    }

    protected function setUp(): void
    {
        $this->runner = SampleFixture::getRunner(new CodeTrees(dirname(__DIR__, 2) . '/Fixtures/Source', [__DIR__]));
    }

    /**
     * @param array{declared: bool, case: array{input?: mixed, expect?: mixed, throws?: string, fails?: bool}} $input
     * @param array{status: string, messageContains: list<non-empty-string>}                                   $expect
     */
    #[DataProvider('provideCases')]
    public function testVector(array $input, array $expect): void
    {
        $outcome = $this->runner->check(
            SampleFixture::getCase($input),
            fn (mixed $value): array => $this->runner->runSteps(
                VectorInput::map($value)['steps'] ?? null,
                $this->call(...),
                $this->project(...)
            )
        );

        self::assertSame($expect['status'], $outcome->status->value, $outcome->message);

        foreach ($expect['messageContains'] as $text) {
            self::assertStringContainsString($text, $outcome->message);
        }
    }

    private function call(VectorStep $step): mixed
    {
        $on = $step->on ?? 'parent';

        return match ($step->call) {
            'add'         => $this->add($on, VectorInput::integer($step->args[0] ?? null)),
            'total'       => $this->totals[$on] ?? 0,
            'object'      => $this->objects[$this->getText($step)] ??= $this->getObject($step),
            'newObject'   => $this->getObject($step),
            'throw'       => throw SampleFixture::getThrowable($this->getText($step)),
            'nativeError' => throw new RuntimeException('The test failed'),
            'rejected'    => null,
            'unsupported' => VectorRunner::unsupported('no greeter'),
            'nested'      => $this->runNested($on, $step->args[0] ?? null),
            default       => throw new VectorDefectException("The test maps no call `$step->call`"),
        };
    }

    private function project(VectorStep $step, mixed $result): mixed
    {
        if ($step->call === 'rejected') {
            throw SampleFixture::getThrowable($this->getText($step));
        }

        return $result instanceof stdClass ? $result->label : $result;
    }

    private function add(string $on, int $number): null
    {
        $this->totals[$on] = ($this->totals[$on] ?? 0) + $number;

        return null;
    }

    private function runNested(string $on, mixed $steps): null
    {
        $this->runner->runNestedSteps(
            $steps,
            fn (VectorStep $step): mixed => $this->call(new VectorStep($step->call, $step->args, $step->on ?? $on))
        );

        return null;
    }

    private function getObject(VectorStep $step): stdClass
    {
        return (object) ['label' => $this->getText($step)];
    }

    private function getText(VectorStep $step): string
    {
        return VectorInput::string($step->args[0] ?? null);
    }
}
