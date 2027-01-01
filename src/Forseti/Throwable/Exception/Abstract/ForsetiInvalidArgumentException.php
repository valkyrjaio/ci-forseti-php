<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Throwable\Exception\Abstract;

use InvalidArgumentException;
use Valkyrja\Forseti\Throwable\Contract\ForsetiThrowable;

abstract class ForsetiInvalidArgumentException extends InvalidArgumentException implements ForsetiThrowable
{
}
