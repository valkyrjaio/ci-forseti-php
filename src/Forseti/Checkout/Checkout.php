<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Checkout;

use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

use function getenv;
use function is_dir;

readonly class Checkout
{
    public const string PATH_VARIABLE = 'VALKYRJA_VECTORS_PATH';

    /**
     * @param string $path The path of a Forseti checkout
     */
    public function __construct(
        public string $path,
    ) {
    }

    /**
     * Create a checkout from the path that an environment holds.
     *
     * @param array<string, string>|null $environment The environment, or null for the one of the process
     */
    public static function fromEnvironment(array|null $environment = null): static
    {
        $path = ($environment ?? getenv())[self::PATH_VARIABLE] ?? '';

        if ($path === '' || ! is_dir($path . '/component')) {
            throw new VectorDefectException(
                'Set ' . self::PATH_VARIABLE . ' to the absolute path of a checkout of Forseti at the pinned revision'
            );
        }

        return new static($path);
    }
}
