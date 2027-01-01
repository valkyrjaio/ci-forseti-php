<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Manifest;

use Valkyrja\Forseti\Support\JsonFile;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

use function array_all;
use function array_diff_key;
use function array_is_list;
use function array_key_exists;
use function array_key_first;
use function array_keys;
use function is_array;
use function is_string;
use function preg_match;

class Manifest
{
    /** @var array<string, true> */
    protected const array KEYS = ['vectors' => true, 'components' => true, 'adapters' => true, 'unbuiltProviders' => true];

    /** @var array{vectors: string, components: list<string>, adapters: array<string, list<string>>, unbuiltProviders: list<string>}|null */
    private array|null $data = null;

    /**
     * @param string $path The path of parity.json
     */
    public function __construct(
        protected readonly string $path,
    ) {
    }

    /**
     * Get the Forseti revision that the manifest pins.
     */
    public function getPinnedRevision(): string
    {
        return $this->getData()['vectors'];
    }

    /**
     * Get the components that the manifest declares.
     *
     * @return list<string>
     */
    public function getDeclaredComponents(): array
    {
        return $this->getData()['components'];
    }

    /**
     * Get the adapters that the manifest declares for a component.
     *
     * @return list<string>
     */
    public function getDeclaredAdapters(string $component): array
    {
        return $this->getData()['adapters'][$component] ?? [];
    }

    /**
     * Get the components for which the manifest declares adapters.
     *
     * @return list<string>
     */
    public function getComponentsWithAdapters(): array
    {
        return array_keys($this->getData()['adapters']);
    }

    /**
     * Get the providers that the manifest lists as not built.
     *
     * @return list<string>
     */
    public function getUnbuiltProviders(): array
    {
        return $this->getData()['unbuiltProviders'];
    }

    /**
     * @return array{vectors: string, components: list<string>, adapters: array<string, list<string>>, unbuiltProviders: list<string>}
     */
    protected function getData(): array
    {
        return $this->data ??= $this->read();
    }

    /**
     * @return array{vectors: string, components: list<string>, adapters: array<string, list<string>>, unbuiltProviders: list<string>}
     */
    protected function read(): array
    {
        $map = JsonFile::readMap($this->path);

        $unknown = array_key_first(array_diff_key($map, static::KEYS));

        if ($unknown !== null) {
            throw $this->getInvalidException("it holds the unknown key `$unknown`");
        }

        return [
            'vectors'          => $this->getRevision($map['vectors'] ?? null),
            'components'       => $this->getNames($map['components'] ?? null, '`components` must be a list of names'),
            'adapters'         => $this->getAdapters(array_key_exists('adapters', $map) ? $map['adapters'] : []),
            'unbuiltProviders' => $this->getNames(
                array_key_exists('unbuiltProviders', $map) ? $map['unbuiltProviders'] : [],
                '`unbuiltProviders` must be a list of names'
            ),
        ];
    }

    protected function getRevision(mixed $value): string
    {
        if (! is_string($value) || preg_match('/\A[0-9a-f]{40}\z/', $value) !== 1) {
            throw $this->getInvalidException('`vectors` must be a full commit SHA');
        }

        return $value;
    }

    /**
     * @return array<string, list<string>>
     */
    protected function getAdapters(mixed $value): array
    {
        $reason   = '`adapters` must map each component to a list of names';
        $adapters = [];

        if (! is_array($value)) {
            throw $this->getInvalidException($reason);
        }

        /** @var mixed $names */
        foreach ($value as $component => $names) {
            if (! is_string($component)) {
                throw $this->getInvalidException($reason);
            }

            $adapters[$component] = $this->getNames($names, $reason);
        }

        return $adapters;
    }

    /**
     * @return list<string>
     */
    protected function getNames(mixed $value, string $reason): array
    {
        if (! is_array($value) || ! array_is_list($value) || ! array_all($value, static fn (mixed $name): bool => is_string($name))) {
            throw $this->getInvalidException($reason);
        }

        /** @var list<string> $value */
        return $value;
    }

    protected function getInvalidException(string $reason): VectorDefectException
    {
        return new VectorDefectException("parity.json is not valid: $reason");
    }
}
