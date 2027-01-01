<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Vector;

use Closure;
use ReflectionClass;
use Throwable;
use Valkyrja\Forseti\Outcome\Data\Outcome;
use Valkyrja\Forseti\Outcome\Enum\OutcomeStatus;
use Valkyrja\Forseti\Support\ValueComparison;
use Valkyrja\Forseti\Support\ValueText;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Throwable\Exception\VectorFailureException;
use Valkyrja\Forseti\Vector\Data\AnyOrderList;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Enum\Comparison;

use function array_is_list;
use function array_values;
use function class_parents;
use function get_debug_type;
use function in_array;
use function is_array;
use function strrpos;
use function substr;

readonly class VectorRunner
{
    /**
     * @param CodeTrees                               $trees Tells an error of the test from one of the port
     * @param (Closure(Throwable): list<string>)|null $names Gives the shared names of a throwable, the outermost
     *                                                       first, or null for the class name
     */
    public function __construct(
        protected CodeTrees $trees,
        protected Closure|null $names = null,
    ) {
    }

    /**
     * Mark a list whose order does not count.
     *
     * @return mixed The marked list, or the value itself when it is no list
     */
    public static function anyOrder(mixed $value): mixed
    {
        return is_array($value) && array_is_list($value) ? new AnyOrderList($value) : $value;
    }

    /**
     * Report that the port has no code for the operation.
     */
    public static function unsupported(string $reason): never
    {
        throw new VectorFailureException("This port does not implement the operation: $reason");
    }

    /**
     * Check one case against the code of the port.
     *
     * @param Closure(mixed): mixed $consumer Calls the code with the input, and gives the projected result
     */
    public function check(VectorCase $case, Closure $consumer): Outcome
    {
        $outcome = $this->getOutcome($case, $consumer);

        if ($case->declared || $outcome->status !== OutcomeStatus::FAILURE) {
            return $outcome;
        }

        return new Outcome(
            OutcomeStatus::GAP,
            "Gap: parity.json does not declare the component `$case->component`. $outcome->message"
        );
    }

    /**
     * @param Closure(mixed): mixed $consumer
     */
    protected function getOutcome(VectorCase $case, Closure $consumer): Outcome
    {
        try {
            /** @var mixed $result */
            $result = $consumer($case->input);
        } catch (Throwable $throwable) {
            return $this->getOutcomeOfThrowable($case, $throwable);
        }

        return $this->getOutcomeOfResult($case, $result);
    }

    protected function getOutcomeOfResult(VectorCase $case, mixed $result): Outcome
    {
        if ($case->throws !== null) {
            return $this->getFailure("Expected `$case->throws`, and the operation returned " . ValueText::fromValue($result));
        }

        if ($case->fails) {
            return $this->getFailure('Expected the operation to fail, and it returned ' . ValueText::fromValue($result));
        }

        if ($case->compare === Comparison::SUBSET) {
            /** @var mixed $result */
            $result = ValueComparison::getSubset($case->expect, $result);
        }

        return ValueComparison::isEqual($case->expect, $result)
            ? new Outcome(OutcomeStatus::PASS)
            : $this->getFailure('Expected: ' . ValueText::fromValue($case->expect) . '. Actual: ' . ValueText::fromValue($result));
    }

    protected function getOutcomeOfThrowable(VectorCase $case, Throwable $throwable): Outcome
    {
        $defect = $this->getDefect($throwable);

        if ($defect !== null) {
            return new Outcome(
                OutcomeStatus::DEFECT,
                'The test itself failed, not the operation: ' . $defect->getMessage()
            );
        }

        $failure = $this->getCause($throwable, static fn (Throwable $cause): bool => $cause instanceof VectorFailureException);

        if ($failure !== null) {
            return $this->getFailure($failure->getMessage());
        }

        if ($case->fails) {
            return new Outcome(OutcomeStatus::PASS);
        }

        return $case->throws === null
            ? $this->getFailure('The operation threw ' . $this->describe($throwable))
            : $this->compareThrowable($case->throws, $case->message, $throwable);
    }

    protected function compareThrowable(string $name, string|null $message, Throwable $throwable): Outcome
    {
        if (! in_array($name, $this->getNames($throwable), true)) {
            return $this->getFailure("Expected `$name`, and the operation threw " . $this->describe($throwable));
        }

        if ($message !== null && $message !== $throwable->getMessage()) {
            return $this->getFailure(
                'Expected the message ' . ValueText::fromValue($message)
                . ', and the operation threw the message ' . ValueText::fromValue($throwable->getMessage())
            );
        }

        return new Outcome(OutcomeStatus::PASS);
    }

    /**
     * Get the throwable in a chain that is a defect of the test, or null when the operation raised each one.
     */
    protected function getDefect(Throwable $throwable): Throwable|null
    {
        return $this->getCause($throwable, fn (Throwable $cause): bool => match (true) {
            $cause instanceof VectorDefectException,
            $this->isAssertionError($cause)             => true,
            ! new ReflectionClass($cause)->isInternal() => false,
            // A cause of an unknown origin leaves the decision to the throwable that wraps it
            default                                     => $this->trees->isRaisedByTests($cause) ?? $cause === $throwable,
        });
    }

    /**
     * Check whether the test framework raised a throwable for a failed assertion.
     */
    protected function isAssertionError(Throwable $throwable): bool
    {
        // The name is a text, because the runner requires no test framework
        return in_array(
            'PHPUnit\Framework\AssertionFailedError',
            [$throwable::class, ...array_values((array) class_parents($throwable))],
            true
        );
    }

    /**
     * Get the first throwable in a chain that a check accepts.
     *
     * @param Closure(Throwable): bool $accepts
     */
    protected function getCause(Throwable $throwable, Closure $accepts): Throwable|null
    {
        for ($cause = $throwable; $cause !== null; $cause = $cause->getPrevious()) {
            if ($accepts($cause)) {
                return $cause;
            }
        }

        return null;
    }

    /**
     * Write the name and the message of a throwable.
     */
    protected function describe(Throwable $throwable): string
    {
        $name = $this->getNames($throwable)[0] ?? $this->getClassName($throwable);

        return "`$name`: " . $throwable->getMessage();
    }

    /**
     * Get the shared names of a throwable, the outermost first.
     *
     * @return list<string>
     */
    protected function getNames(Throwable $throwable): array
    {
        return $this->names === null ? [$this->getClassName($throwable)] : ($this->names)($throwable);
    }

    /**
     * Get the name of a class without its namespace.
     */
    protected function getClassName(Throwable $throwable): string
    {
        $class = get_debug_type($throwable);

        return substr($class, (int) strrpos("\\$class", '\\'));
    }

    protected function getFailure(string $message): Outcome
    {
        return new Outcome(OutcomeStatus::FAILURE, $message);
    }
}
