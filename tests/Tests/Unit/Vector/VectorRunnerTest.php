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

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;
use Valkyrja\Forseti\Outcome\Enum\OutcomeStatus;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\Source\SampleErrorFixture;
use Valkyrja\Forseti\Tests\Fixtures\Source\SampleFirstExceptionFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\CodeTrees;
use Valkyrja\Forseti\Vector\Data\AnyOrderList;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Enum\Comparison;
use Valkyrja\Forseti\Vector\VectorRunner;

final class VectorRunnerTest extends ForsetiTestCase
{
    private const string SOURCE = __DIR__ . '/../../Fixtures/Source';

    /**
     * @return array<string, array{names: (Closure(Throwable): list<string>)|null, throwable: Throwable, throws: string|null, status: OutcomeStatus, message: string}>
     */
    public static function provideThrowables(): array
    {
        $names = static fn (): array => ['Outer', 'Inner'];

        return [
            'the class name by default'          => ['names' => null, 'throwable' => new SampleFirstExceptionFixture(), 'throws' => 'SampleFirstExceptionFixture', 'status' => OutcomeStatus::PASS, 'message' => ''],
            'the class name with no namespace'   => ['names' => null, 'throwable' => SampleErrorFixture::get(), 'throws' => 'RuntimeException', 'status' => OutcomeStatus::PASS, 'message' => ''],
            'the full class name does not agree' => ['names' => null, 'throwable' => new SampleFirstExceptionFixture('a'), 'throws' => SampleFirstExceptionFixture::class, 'status' => OutcomeStatus::FAILURE, 'message' => 'Expected `' . SampleFirstExceptionFixture::class . '`, and the operation threw `SampleFirstExceptionFixture`: a'],
            'an inner shared name'               => ['names' => $names, 'throwable' => new SampleFirstExceptionFixture(), 'throws' => 'Inner', 'status' => OutcomeStatus::PASS, 'message' => ''],
            'a message holds the outermost name' => ['names' => $names, 'throwable' => new SampleFirstExceptionFixture('a'), 'throws' => null, 'status' => OutcomeStatus::FAILURE, 'message' => 'The operation threw `Outer`: a'],
            'a throwable with no shared name'    => ['names' => static fn (): array => [], 'throwable' => new SampleFirstExceptionFixture('a'), 'throws' => 'SampleFirstExceptionFixture', 'status' => OutcomeStatus::FAILURE, 'message' => 'Expected `SampleFirstExceptionFixture`, and the operation threw `SampleFirstExceptionFixture`: a'],
            'a defect that two throwables wrap'  => ['names' => null, 'throwable' => new SampleFirstExceptionFixture(previous: new SampleFirstExceptionFixture(previous: new RuntimeException('a'))), 'throws' => 'SampleFirstExceptionFixture', 'status' => OutcomeStatus::DEFECT, 'message' => 'The test itself failed, not the operation: a'],
        ];
    }

    /**
     * @param (Closure(Throwable): list<string>)|null $names
     */
    #[DataProvider('provideThrowables')]
    public function testTheNamesOfAThrowable(
        Closure|null $names,
        Throwable $throwable,
        string|null $throws,
        OutcomeStatus $status,
        string $message
    ): void {
        $runner  = new VectorRunner(new CodeTrees(self::SOURCE, [__DIR__]), $names);
        $case    = new VectorCase('a', 'sample', null, null, $throws, false, null, Comparison::EXACT, true);
        $outcome = $runner->check($case, static fn (): never => throw $throwable);

        self::assertSame($status, $outcome->status);
        self::assertSame($message, $outcome->message);
    }

    public function testOnlyAListHasNoOrder(): void
    {
        self::assertInstanceOf(AnyOrderList::class, VectorRunner::anyOrder([1, 2]));
        self::assertSame(['a' => 1], VectorRunner::anyOrder(['a' => 1]));
        self::assertNull(VectorRunner::anyOrder(null));
    }

    public function testACaughtSameStepKeepsNull(): void
    {
        $runner  = new VectorRunner(new CodeTrees(self::SOURCE, [__DIR__]));
        $results = $runner->runSteps(
            [['call' => 'a'], ['call' => 'same', 'args' => [0, 0], 'catches' => true]],
            static fn (): int => 1
        );

        self::assertSame([1, null], $results);
    }

    public function testANestedStepDoesNotCatchADefect(): void
    {
        $runner = new VectorRunner(new CodeTrees(self::SOURCE, [__DIR__]));

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('The test maps no call `a`');

        $runner->runNestedSteps(
            [['call' => 'a', 'catches' => true]],
            static fn (): never => throw new VectorDefectException('The test maps no call `a`')
        );
    }

    public function testASameStepNamesTwoEarlierSteps(): void
    {
        $runner = new VectorRunner(new CodeTrees(self::SOURCE, [__DIR__]));

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('The test reads an integer, and the vector holds null');

        $runner->runSteps([['call' => 'a'], ['call' => 'same', 'args' => [0]]], static fn (): int => 1);
    }
}
