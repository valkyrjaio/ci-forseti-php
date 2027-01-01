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

use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\GitRepositoryFixture;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Vector\VectorParity;

use function file_put_contents;
use function str_repeat;

final class PinnedRevisionTest extends ForsetiTestCase
{
    /** @var list<GitRepositoryFixture> */
    private array $repositories = [];

    /**
     * @return array<string, array{input: array<string, mixed>, expect: array<string, mixed>}>
     */
    public static function provideCases(): array
    {
        return HarnessVectorFixture::provide('pinned-revision');
    }

    #[Override]
    protected function tearDown(): void
    {
        foreach ($this->repositories as $repository) {
            $repository->directory->remove();
        }

        parent::tearDown();
    }

    /**
     * @param array{state: string, continuousIntegration: bool}              $input
     * @param array{status: string, messageContains: list<non-empty-string>} $expect
     */
    #[DataProvider('provideCases')]
    public function testVector(array $input, array $expect): void
    {
        [$checkout, $pin] = $this->build($input['state']);

        $manifest = $this->repositories[0]->directory->write('parity.json', ['vectors' => $pin, 'components' => []]);
        $outcome  = new VectorParity(
            $checkout,
            new Manifest($manifest),
            $input['continuousIntegration'] ? ['CI' => 'true'] : ['CI' => '']
        )->pinnedRevision();

        self::assertSame($expect['status'], $outcome->status->value, $outcome->message);

        foreach ($expect['messageContains'] as $text) {
            self::assertStringContainsString($text, $outcome->message);
        }
    }

    /**
     * Build the repository of a state, and get its checkout and the revision to pin.
     *
     * @return array{Checkout, string}
     */
    private function build(string $state): array
    {
        $repository  = $this->createRepository($state === 'inside-another-repository' ? 'copy' : '.');
        $root        = $repository->root;
        $environment = $repository->getEnvironment();

        if ($state === 'plain-copy') {
            return [new Checkout($root, $environment), str_repeat('a', 40)];
        }

        $repository->initialize();

        if ($state === 'no-commit') {
            return [new Checkout($root, $environment), str_repeat('a', 40)];
        }

        $pin = $repository->commit();

        match ($state) {
            'at-another-revision'     => $repository->commit('Add one more commit'),
            'changed-vector'          => file_put_contents("$root/component/sample/vectors/greeter.greet.json", '{}'),
            'new-vector'              => file_put_contents("$root/component/sample/vectors/greeter.leave.json", '{}'),
            'new-directory'           => $repository->directory->write('repository/component/added/vectors/greeter.greet.json', []),
            'changed-elsewhere'       => file_put_contents("$root/NOTES.md", 'Notes'),
            'broken-index'            => file_put_contents("$root/.git/index", 'broken'),
            'at-the-pin',
            'inside-another-repository',
            'git-variable-names-another-repository',
            'through-a-symbolic-link' => null,
            default                   => throw new LogicException("Unknown state `$state`"),
        };

        return [
            match ($state) {
                'inside-another-repository'             => new Checkout("$root/copy", $environment),
                'git-variable-names-another-repository' => new Checkout($root, ['GIT_DIR' => $this->createOtherRepository()] + $environment),
                'through-a-symbolic-link'               => new Checkout($repository->link(), $environment),
                default                                 => new Checkout($root, $environment),
            },
            $pin,
        ];
    }

    private function createRepository(string $copy = '.'): GitRepositoryFixture
    {
        return $this->repositories[] = new GitRepositoryFixture($copy);
    }

    /**
     * Create a repository at another revision, and get the path of its git directory.
     */
    private function createOtherRepository(): string
    {
        $repository = $this->createRepository();
        $repository->initialize();
        $repository->commit('Add the vectors to another repository');

        return "$repository->root/.git";
    }
}
