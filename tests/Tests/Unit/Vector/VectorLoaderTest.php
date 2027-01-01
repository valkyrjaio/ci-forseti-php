<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Vector;

use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Tests\Fixtures\TemporaryDirectoryFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\VectorLoader;

final class VectorLoaderTest extends ForsetiTestCase
{
    private VectorLoader $loader;

    private string $checkout;

    private TemporaryDirectoryFixture $directory;

    protected function setUp(): void
    {
        $this->directory = new TemporaryDirectoryFixture();
        $this->checkout  = HarnessVectorFixture::getPath('checkouts/valid');
        $this->loader    = new VectorLoader(
            new Checkout($this->checkout),
            new Manifest(HarnessVectorFixture::getPath('manifests/declared.json'))
        );
    }

    protected function tearDown(): void
    {
        $this->directory->remove();
    }

    public function testACaseIsDeclaredOnlyWhenItsOwnComponentIs(): void
    {
        $loader = $this->getLoader(['components' => ['other'], 'adapters' => ['sample' => ['disk']]], new Checkout($this->checkout));

        self::assertFalse($loader->getCases('sample.disk.write')[0]->declared);
    }

    public function testAnAdapterOfAnotherComponentIsNotDeclared(): void
    {
        $loader = $this->getLoader(['components' => ['sample'], 'adapters' => ['other' => ['disk']]], new Checkout($this->checkout));

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('parity.json does not declare it for `sample`');

        $loader->getCases('sample.disk.write');
    }

    public function testTheAdapterIsCheckedBeforeTheFixtures(): void
    {
        $this->directory->write('component/mail/vectors/send.json', ['operation' => 'mail.send', 'adapter' => 'smtp', 'cases' => [['id' => 'a', 'input' => ['fixture' => 'absent'], 'expect' => 1]]]);

        $loader = $this->getLoader(['components' => []], new Checkout($this->directory->path));

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('needs the adapter `smtp`');

        $loader->getCases('mail.send');
    }

    public function testTheAdapterOfAnyComponentCanBeDeclared(): void
    {
        $this->directory->write('component/mail/vectors/send.json', ['operation' => 'mail.send', 'adapter' => 'smtp', 'cases' => [['id' => 'a', 'expect' => 1]]]);

        $loader = $this->getLoader(['components' => [], 'adapters' => ['mail' => ['smtp']]], new Checkout($this->directory->path));

        self::assertSame('mail', $loader->getCases('mail.send')[0]->component);
    }

    public function testTheManifestIsCheckedBeforeTheOperation(): void
    {
        $loader = $this->getLoader(['components' => null], new Checkout($this->checkout));

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('parity.json is not valid: `components` must be a list of names');

        $loader->getCases('sample.greeter.leave');
    }

    public function testAFixtureReferenceWithNoPath(): void
    {
        $this->directory->write('component/mail/vectors/send.json', ['operation' => 'mail.send', 'cases' => [['id' => 'a', 'input' => ['fixture' => ['é/a.json']], 'expect' => 1]]]);

        $loader = $this->getLoader(['components' => []], new Checkout($this->directory->path));

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('The fixture `["é/a.json"]` of the component `mail` is not a file');

        $loader->getCases('mail.send');
    }

    public function testGetOperationsGivesTheOperationsOfThePortInOrder(): void
    {
        foreach (['send-all' => null, 'send' => null, 'smtp' => 'smtp', 'log' => 'log'] as $name => $adapter) {
            $this->directory->write("component/mail/vectors/$name.json", [
                'operation' => "mail.$name",
                'cases'     => [['id' => 'a', 'expect' => 1]],
            ] + ($adapter === null ? [] : ['adapter' => $adapter]));
        }

        $loader = $this->getLoader(['components' => ['mail'], 'adapters' => ['mail' => ['smtp']]], new Checkout($this->directory->path));

        self::assertSame(['mail.send', 'mail.send-all', 'mail.smtp'], $loader->getOperations('mail'));
    }

    public function testGetKnownComponentsGivesOnlyTheEntriesOfTheComponentDirectory(): void
    {
        $this->directory->write('vectors/a.json', []);
        $this->directory->write('component/view/vectors/a.json', []);
        $this->directory->write('component/mail/vectors/a.json', []);
        $this->directory->write('component/bare/README.json', []);

        $loader = $this->getLoader(['components' => []], new Checkout($this->directory->path));

        self::assertSame(['mail', 'view'], $loader->getKnownComponents());
    }

    public function testGetFixtureGivesTheSourceOfAFileOrADirectory(): void
    {
        self::assertSame("$this->checkout/component/sample/fixtures/letters", $this->loader->getFixture('sample', 'letters'));
        self::assertSame(
            "$this->checkout/component/sample/fixtures/letters/greeting.json",
            $this->loader->getFixture('sample', 'letters/greeting.json')
        );
    }

    public function testGetFixtureRejectsAMissingFixture(): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage('The fixture `absent` of the component `sample` does not exist');

        $this->loader->getFixture('sample', 'absent');
    }

    /**
     * @param array<string, mixed> $manifest The manifest without its pin
     */
    private function getLoader(array $manifest, Checkout $checkout): VectorLoader
    {
        $pin = ['vectors' => '0123456789abcdef0123456789abcdef01234567'];

        return new VectorLoader($checkout, new Manifest($this->directory->write('parity.json', $pin + $manifest)));
    }
}
