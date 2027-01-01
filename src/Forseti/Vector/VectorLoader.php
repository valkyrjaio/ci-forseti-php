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
use Valkyrja\Forseti\Support\ValueText;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Data\VectorFile;
use Valkyrja\Forseti\Vector\Factory\VectorFileFactory;

use function array_diff;
use function array_filter;
use function array_keys;
use function array_map;
use function array_values;
use function explode;
use function file_exists;
use function in_array;
use function is_array;
use function is_dir;
use function is_file;
use function is_string;
use function scandir;
use function sort;
use function str_ends_with;
use function strlen;
use function substr;
use function sys_get_temp_dir;

use const SORT_STRING;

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
        $file      = $this->getFile($operation);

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

    /**
     * Get each component that has a `vectors/` directory, in order.
     *
     * @return list<string>
     */
    public function getKnownComponents(): array
    {
        $directory = "{$this->checkout->path}/component";

        return array_values(array_filter(
            $this->getNames($directory),
            static fn (string $name): bool => is_dir("$directory/$name/vectors")
        ));
    }

    /**
     * Get each declared adapter that no vector file of its component names, as `component.name`, in order.
     *
     * @return list<string>
     */
    public function getUnknownAdapters(): array
    {
        $known   = $this->getKnownComponents();
        $unknown = [];

        foreach ($this->manifest->getComponentsWithAdapters() as $component) {
            $adapters = in_array($component, $known, true) ? $this->getAdapters($component) : [];

            foreach (array_diff($this->manifest->getDeclaredAdapters($component), $adapters) as $adapter) {
                $unknown[] = "$component.$adapter";
            }
        }

        sort($unknown, SORT_STRING);

        return $unknown;
    }

    /**
     * Get the operations of one component that the port consumes, in order.
     *
     * @return list<string>
     */
    public function getOperations(string $component): array
    {
        $declared = [null, ...$this->manifest->getDeclaredAdapters($component)];

        return array_values(array_filter(
            $this->getAllOperations($component),
            fn (string $operation): bool => in_array($this->getFile($operation)->adapter, $declared, true)
        ));
    }

    /**
     * Get each adapter that a vector file of a component names, and null for a file that names none.
     *
     * @return list<string|null>
     */
    protected function getAdapters(string $component): array
    {
        return array_map(
            fn (string $operation): string|null => $this->getFile($operation)->adapter,
            $this->getAllOperations($component)
        );
    }

    /**
     * Get the operation of each vector file of a component, in order.
     *
     * @return list<string>
     */
    protected function getAllOperations(string $component): array
    {
        $files = array_filter(
            $this->getNames("{$this->checkout->path}/component/$component/vectors"),
            static fn (string $name): bool => str_ends_with($name, '.json')
        );

        $operations = array_map(
            static fn (string $name): string => "$component." . substr($name, 0, -strlen('.json')),
            $files
        );

        // The extension changes the order of `all.json` and `all-by.json`
        sort($operations, SORT_STRING);

        return $operations;
    }

    /**
     * Get the name of each entry of a directory, in order.
     *
     * @return list<string>
     */
    protected function getNames(string $directory): array
    {
        $names = @scandir($directory);

        if ($names === false) {
            throw new VectorDefectException("Cannot read `$directory`: it is not a readable directory");
        }

        $names = array_diff($names, ['.', '..']);

        sort($names, SORT_STRING);

        return $names;
    }

    protected function getFile(string $operation): VectorFile
    {
        $declared = in_array(explode('.', $operation)[0], $this->manifest->getDeclaredComponents(), true);

        return VectorFileFactory::fromMap($operation, JsonFile::readMap($this->getVectorPath($operation)), $declared);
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
        $fixture   = is_string($reference) ? $reference : ValueText::fromValue($reference);
        $path      = is_string($reference) ? $this->getFixture($component, $reference) : '';

        if (! is_file($path)) {
            throw new VectorDefectException("The fixture `$fixture` of the component `$component` is not a file");
        }

        return TemporaryCopy::create($path, sys_get_temp_dir());
    }
}
