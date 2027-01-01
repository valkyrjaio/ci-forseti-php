<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Checkout;

use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\GitRepositoryFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorFailureException;

use function file_put_contents;
use function getenv;
use function putenv;
use function rename;
use function unlink;

final class CheckoutTest extends ForsetiTestCase
{
    public function testFromEnvironmentReadsTheProcessByDefault(): void
    {
        self::assertSame(getenv('VALKYRJA_VECTORS_PATH'), Checkout::fromEnvironment()->path);
    }

    public function testFromEnvironmentGivesTheSubclassThatCallsIt(): void
    {
        $checkout = new readonly class('') extends Checkout {
        };

        self::assertInstanceOf($checkout::class, $checkout::fromEnvironment());
    }

    public function testFromEnvironmentGivesTheEnvironmentToGit(): void
    {
        $repository = new GitRepositoryFixture();

        try {
            $repository->initialize();
            $revision = $repository->commit();
            // Git reads its configuration from the home directory, and a broken one stops it.
            $variables = ['VALKYRJA_VECTORS_PATH' => $repository->root] + $repository->getEnvironment();

            self::assertSame($revision, Checkout::fromEnvironment($variables)->getRevision());

            file_put_contents("{$repository->directory->path}/.gitconfig", '[');

            self::assertNull(Checkout::fromEnvironment($variables)->getRevision());
        } finally {
            $repository->directory->remove();
        }
    }

    public function testChangesAreInOrderAndHoldTheWholePath(): void
    {
        $repository = new GitRepositoryFixture();

        try {
            $repository->initialize();
            $repository->commit();
            $vectors = "$repository->root/component/sample/vectors";

            unlink("$vectors/greeter.greet.json");
            rename("$vectors/greeter.read.json", "$repository->root/component/é b.json");
            $repository->stage();
            file_put_contents("$repository->root/A.md", '');

            self::assertSame(
                [
                    'A.md',
                    'component/sample/vectors/greeter.greet.json',
                    'component/sample/vectors/greeter.read.json',
                    'component/é b.json',
                ],
                new Checkout($repository->root, $repository->getEnvironment())->getChanges()
            );
        } finally {
            $repository->directory->remove();
        }
    }

    public function testAGitThatDoesNotStartIsAFailure(): void
    {
        $path = getenv('PATH');

        putenv('PATH=/nonexistent');

        try {
            $this->expectException(VectorFailureException::class);
            $this->expectExceptionMessage('Git cannot read the revision of the Forseti checkout');

            new Checkout('/')->getRevision();
        } finally {
            putenv("PATH=$path");
        }
    }
}
