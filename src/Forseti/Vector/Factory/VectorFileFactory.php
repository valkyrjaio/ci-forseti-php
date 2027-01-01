<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Vector\Factory;

use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Data\VectorFile;
use Valkyrja\Forseti\Vector\Enum\Comparison;

use function array_diff_key;
use function array_intersect_key;
use function array_is_list;
use function array_key_exists;
use function array_key_first;
use function array_values;
use function count;
use function explode;
use function is_array;
use function is_string;

class VectorFileFactory
{
    /** @var array<string, true> */
    protected const array FILE_KEYS = ['operation' => true, 'returns' => true, 'compare' => true, 'adapter' => true, 'cases' => true];

    /** @var array<string, true> */
    protected const array CASE_KEYS = ['id' => true, 'input' => true, 'expect' => true, 'throws' => true, 'message' => true, 'fails' => true];

    /** @var array<string, true> */
    protected const array OUTCOME_KEYS = ['expect' => true, 'throws' => true, 'fails' => true];

    /**
     * Create a vector file from its decoded map.
     *
     * @param array<array-key, mixed> $map      The decoded map
     * @param bool                    $declared Whether the manifest declares the component of the operation
     */
    public static function fromMap(string $operation, array $map, bool $declared): VectorFile
    {
        $unknown = array_key_first(array_diff_key($map, static::FILE_KEYS));

        if ($unknown !== null) {
            throw static::getInvalidException($operation, "it holds the unknown key `$unknown`");
        }

        static::validateOperation($operation, $map['operation'] ?? null);

        $compare = static::getCompare($operation, $map);
        $adapter = static::getAdapter($operation, $map);

        return new VectorFile($adapter, static::getCases($operation, $map['cases'] ?? null, $compare, $declared));
    }

    protected static function validateOperation(string $operation, mixed $named): void
    {
        if ($named !== $operation) {
            throw static::getInvalidException($operation, 'it names the operation `' . (is_string($named) ? $named : '') . '`');
        }
    }

    /**
     * @param array<array-key, mixed> $map
     */
    protected static function getCompare(string $operation, array $map): Comparison
    {
        if (! array_key_exists('compare', $map)) {
            return Comparison::EXACT;
        }

        if ($map['compare'] !== Comparison::SUBSET->value) {
            throw static::getInvalidException($operation, '`compare` must be `subset`');
        }

        return Comparison::SUBSET;
    }

    /**
     * @param array<array-key, mixed> $map
     */
    protected static function getAdapter(string $operation, array $map): string|null
    {
        if (! array_key_exists('adapter', $map)) {
            return null;
        }

        if (! is_string($map['adapter'])) {
            throw static::getInvalidException($operation, '`adapter` must be a string');
        }

        return $map['adapter'];
    }

    /**
     * @return list<VectorCase>
     */
    protected static function getCases(string $operation, mixed $cases, Comparison $compare, bool $declared): array
    {
        if (! is_array($cases) || $cases === [] || ! array_is_list($cases)) {
            throw static::getInvalidException($operation, 'it holds no cases');
        }

        $created = [];

        foreach ($cases as $index => $case) {
            if (! is_array($case)) {
                throw static::getInvalidException($operation, "case $index has no id");
            }

            $id = static::getId($operation, $index, $case);

            if (array_key_exists($id, $created)) {
                throw static::getInvalidException($operation, "the id `$id` appears twice");
            }

            static::validateCase($operation, $id, $case);

            /** @var array{input?: mixed, expect?: mixed, throws?: string, message?: string, fails?: true} $case */
            $created[$id] = static::createCase($operation, $id, $case, $compare, $declared);
        }

        return array_values($created);
    }

    /**
     * @param array<array-key, mixed> $case
     */
    protected static function getId(string $operation, int $index, array $case): string
    {
        $id = $case['id'] ?? '';

        if (! is_string($id) || $id === '') {
            throw static::getInvalidException($operation, "case $index has no id");
        }

        return $id;
    }

    /**
     * @param array{input?: mixed, expect?: mixed, throws?: string, message?: string, fails?: true} $case
     */
    protected static function createCase(string $operation, string $id, array $case, Comparison $compare, bool $declared): VectorCase
    {
        return new VectorCase(
            id: $id,
            component: explode('.', $operation)[0],
            input: $case['input'] ?? null,
            expect: $case['expect'] ?? null,
            throws: $case['throws'] ?? null,
            fails: $case['fails'] ?? false,
            message: $case['message'] ?? null,
            compare: $compare,
            declared: $declared,
        );
    }

    /**
     * @param array<array-key, mixed> $case
     */
    protected static function validateCase(string $operation, string $id, array $case): void
    {
        $unknown = array_key_first(array_diff_key($case, static::CASE_KEYS));

        if ($unknown !== null) {
            throw static::getInvalidException($operation, "the case `$id` holds the unknown key `$unknown`");
        }

        if (count(array_intersect_key($case, static::OUTCOME_KEYS)) !== 1) {
            throw static::getInvalidException($operation, "the case `$id` must hold one of `expect`, `throws` and `fails`");
        }

        if (array_key_exists('throws', $case) && ! is_string($case['throws'])) {
            throw static::getInvalidException($operation, "`throws` of the case `$id` must be a string");
        }

        if (array_key_exists('message', $case) && (! is_string($case['message']) || ! array_key_exists('throws', $case))) {
            throw static::getInvalidException($operation, "`message` of the case `$id` must be a string beside `throws`");
        }

        if (array_key_exists('fails', $case) && $case['fails'] !== true) {
            throw static::getInvalidException($operation, "`fails` of the case `$id` must be `true`");
        }
    }

    protected static function getInvalidException(string $operation, string $reason): VectorDefectException
    {
        return new VectorDefectException("The vector file of the operation `$operation` is not valid: $reason");
    }
}
