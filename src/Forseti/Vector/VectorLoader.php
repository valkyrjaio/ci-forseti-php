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

use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Support\JsonFile;
use Valkyrja\Forseti\Support\TemporaryCopy;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Factory\VectorFileFactory;

use function array_keys;
use function array_map;
use function explode;
use function file_exists;
use function in_array;
use function is_array;
use function is_file;
use function is_string;
use function json_encode;
use function sys_get_temp_dir;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_LINE_TERMINATORS;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

readonly class VectorLoader
{
    public function __construct(
        protected Checkout $checkout,
        protected Manifest $manifest,
    ) {
    }

    /**
     * Get the cases of one operation, in the order of the file.
     *
     * @return list<VectorCase>
     */
    public function getCases(string $operation): array
    {
        $component = explode('.', $operation)[0];
        $declared  = in_array($component, $this->manifest->getDeclaredComponents(), true);
        $file      = VectorFileFactory::fromMap($operation, JsonFile::readMap($this->getVectorPath($operation)), $declared);

        $this->validateAdapter($operation, $component, $file->adapter);

        return array_map(
            fn (VectorCase $case): VectorCase => $case->withInput($this->copyFixtures($component, $case->input)),
            $file->cases
        );
    }

    /**
     * Get the path of a fixture file or directory of a component, for a test that only reads it.
     */
    public function getFixture(string $component, string $fixture): string
    {
        $path = "{$this->checkout->path}/component/$component/fixtures/$fixture";

        if (! file_exists($path)) {
            throw new VectorDefectException("The fixture `$fixture` of the component `$component` does not exist");
        }

        return $path;
    }

    protected function getVectorPath(string $operation): string
    {
        $parts = explode('.', $operation, 2);
        $path  = "{$this->checkout->path}/component/$parts[0]/vectors/" . ($parts[1] ?? '') . '.json';

        if (! is_file($path)) {
            throw new VectorDefectException("No vectors exist for the operation `$operation`");
        }

        return $path;
    }

    protected function validateAdapter(string $operation, string $component, string|null $adapter): void
    {
        if ($adapter !== null && ! in_array($adapter, $this->manifest->getDeclaredAdapters($component), true)) {
            throw new VectorDefectException(
                "The operation `$operation` needs the adapter `$adapter`, and parity.json does not declare it for `$component`"
            );
        }
    }

    /**
     * Replace each fixture reference in a value with the path of a copy of its own.
     */
    protected function copyFixtures(string $component, mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_keys($value) !== ['fixture']) {
            return array_map(fn (mixed $item): mixed => $this->copyFixtures($component, $item), $value);
        }

        /** @var mixed $reference */
        $reference = $value['fixture'];
        $fixture   = is_string($reference)
            ? $reference
            : json_encode($reference, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS);
        $path      = is_string($reference) ? $this->getFixture($component, $reference) : '';

        if (! is_file($path)) {
            throw new VectorDefectException("The fixture `$fixture` of the component `$component` is not a file");
        }

        return TemporaryCopy::create($path, sys_get_temp_dir());
    }
}
