<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Manifest;

use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;

use function dirname;
use function file_put_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class ManifestTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{content: string, message: string}>
     */
    public static function provideInvalidContents(): array
    {
        $pin = '"vectors": "0123456789abcdef0123456789abcdef01234567"';

        return [
            'a pin with a line break'       => ['content' => '{"vectors": "0123456789abcdef0123456789abcdef01234567\n", "components": []}', 'message' => '`vectors` must be a full commit SHA'],
            'a component that is no name'   => ['content' => "{{$pin}, \"components\": [1]}", 'message' => '`components` must be a list of names'],
            'a map of components'           => ['content' => "{{$pin}, \"components\": {\"a\": \"b\"}}", 'message' => '`components` must be a list of names'],
            'null adapters'                 => ['content' => "{{$pin}, \"components\": [], \"adapters\": null}", 'message' => '`adapters` must map each component to a list of names'],
            'a list of adapters'            => ['content' => "{{$pin}, \"components\": [], \"adapters\": [[\"disk\"]]}", 'message' => '`adapters` must map each component to a list of names'],
            'null unbuilt providers'        => ['content' => "{{$pin}, \"components\": [], \"unbuiltProviders\": null}", 'message' => '`unbuiltProviders` must be a list of names'],
            'an unknown key before the pin' => ['content' => '{"pin": "a"}', 'message' => 'it holds the unknown key `pin`'],
        ];
    }

    public function testEveryKey(): void
    {
        $manifest = new Manifest(HarnessVectorFixture::getPath('manifests/every-key.json'));

        self::assertSame('0123456789abcdef0123456789abcdef01234567', $manifest->getPinnedRevision());
        self::assertSame(['sample'], $manifest->getDeclaredComponents());
        self::assertSame(['disk'], $manifest->getDeclaredAdapters('sample'));
        self::assertSame([], $manifest->getDeclaredAdapters('other'));
        self::assertSame(['view'], $manifest->getUnbuiltProviders());
    }

    public function testOptionalKeys(): void
    {
        $manifest = new Manifest(HarnessVectorFixture::getPath('manifests/undeclared-adapter.json'));

        self::assertSame([], $manifest->getDeclaredAdapters('sample'));
        self::assertSame([], $manifest->getUnbuiltProviders());
    }

    public function testTheManifestOfThisPackageIsValid(): void
    {
        $manifest = new Manifest(dirname(__DIR__, 4) . '/parity.json');

        self::assertSame([], $manifest->getDeclaredComponents());
    }

    public function testTheFileIsReadOnce(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'forseti');

        file_put_contents($path, '{"vectors": "0123456789abcdef0123456789abcdef01234567", "components": ["sample"]}');

        $manifest = new Manifest($path);

        self::assertSame(['sample'], $manifest->getDeclaredComponents());

        unlink($path);

        self::assertSame(['sample'], $manifest->getDeclaredComponents());
    }

    #[DataProvider('provideInvalidContents')]
    public function testInvalidContent(string $content, string $message): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'forseti');

        file_put_contents($path, $content);

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage("parity.json is not valid: $message");

        try {
            new Manifest($path)->getPinnedRevision();
        } finally {
            unlink($path);
        }
    }
}
