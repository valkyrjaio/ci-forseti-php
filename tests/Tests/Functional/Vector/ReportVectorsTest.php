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

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\IncompleteTestError;
use Throwable;
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Outcome\Data\Outcome;
use Valkyrja\Forseti\Outcome\Enum\OutcomeStatus;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Tests\Fixtures\SampleFixture;
use Valkyrja\Forseti\Vector\CodeTrees;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Trait\VectorReporter;
use Valkyrja\Forseti\Vector\VectorInput;
use Valkyrja\Forseti\Vector\VectorLoader;
use Valkyrja\Forseti\Vector\VectorRunner;

use function array_keys;
use function dirname;

final class ReportVectorsTest extends ForsetiTestCase
{
    use VectorReporter;

    /**
     * @return array<string, array{case: VectorCase}>
     */
    public static function provideGreetings(): array
    {
        return self::provideVectors('sample.greeter.greet');
    }

    /**
     * @return array<string, array{status: OutcomeStatus, throwable: class-string<Throwable>}>
     */
    public static function provideReports(): array
    {
        return [
            'a failure' => ['status' => OutcomeStatus::FAILURE, 'throwable' => AssertionFailedError::class],
            'a defect'  => ['status' => OutcomeStatus::DEFECT, 'throwable' => AssertionFailedError::class],
            'a gap'     => ['status' => OutcomeStatus::GAP, 'throwable' => IncompleteTestError::class],
            'a skip'    => ['status' => OutcomeStatus::SKIP, 'throwable' => IncompleteTestError::class],
        ];
    }

    protected static function getVectorLoader(): VectorLoader
    {
        return new VectorLoader(
            new Checkout(HarnessVectorFixture::getPath('checkouts/valid')),
            new Manifest(HarnessVectorFixture::getPath('manifests/declared.json'))
        );
    }

    protected static function getVectorRunner(): VectorRunner
    {
        return SampleFixture::getRunner(new CodeTrees(dirname(__DIR__, 2) . '/Fixtures/Source', [__DIR__]));
    }

    #[DataProvider('provideGreetings')]
    public function testVector(VectorCase $case): void
    {
        self::assertVector($case, static fn (mixed $input): string|null => match (VectorInput::string($input)) {
            ''        => null,
            ' '       => throw SampleFixture::getThrowable('SampleFirstException', 'The name is unknown.'),
            'nobody',
            'refused' => throw SampleFixture::getThrowable('SampleFirstException'),
            default   => "Hello, $input",
        });
    }

    /**
     * @param class-string<Throwable> $throwable
     */
    #[DataProvider('provideReports')]
    public function testTheReportOfAnOutcomeThatIsNoPass(OutcomeStatus $status, string $throwable): void
    {
        try {
            self::assertOutcome(new Outcome($status, 'The reason'));
        } catch (Throwable $report) {
            self::assertSame($throwable, $report::class);
            self::assertSame('The reason', $report->getMessage());

            return;
        }

        self::fail('The outcome passed');
    }

    public function testAPassCountsAsAnAssertion(): void
    {
        $count = self::getCount();

        self::assertOutcome(new Outcome(OutcomeStatus::PASS));

        self::assertSame($count + 1, self::getCount());
    }

    public function testEachRowHasTheIdOfItsCase(): void
    {
        $rows = self::provideVectors('sample.greeter.describe');

        self::assertSame(['a-case-with-no-input'], array_keys($rows));
        self::assertSame('a-case-with-no-input', $rows['a-case-with-no-input']['case']->id);
    }
}
