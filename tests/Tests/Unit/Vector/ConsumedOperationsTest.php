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

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Tests\Fixtures\HarnessVectorFixture;
use Valkyrja\Forseti\Tests\Fixtures\TemporaryDirectoryFixture;
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\VectorParity;

use function file_put_contents;
use function mkdir;
use function symlink;

final class ConsumedOperationsTest extends ForsetiTestCase
{
    private TemporaryDirectoryFixture $directory;

    private VectorParity $parity;

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function provideSources(): array
    {
        return [
            'the loader'                 => ['$loader->getCases(\'mail.send\');', ['mail.send']],
            'the reporter'               => ['self::provideVectors(\'mail.send\');', ['mail.send']],
            'a double quoted string'     => ['$loader->getCases("mail.send");', ['mail.send']],
            'a string on its own line'   => ["\$loader->getCases(\n    // The operation\n    'mail.send',\n);", ['mail.send']],
            'a second argument'          => ['self::provideVectors(\'mail.send\', 1);', ['mail.send']],
            'several calls'              => ['a(getCases(\'mail.send\'), getCases(\'mail.log\'));', ['mail.log', 'mail.send']],
            'the same operation twice'   => ['getCases(\'mail.send\'); getCases(\'mail.send\');', ['mail.send']],
            'a comment'                  => ['// $loader->getCases(\'mail.send\');', []],
            'a string that holds a call' => ['$a = "getCases(\'mail.send\')";', []],
            'another method'             => ['$loader->getFixture(\'mail.send\');', []],
            'a joined string'            => ['$loader->getCases(\'mail.\' . $name);', []],
            'a constant'                 => ['$loader->getCases(self::OPERATION);', []],
            'a variable in the string'   => ['$loader->getCases("mail.$name");', []],
            'a declaration'              => ['function getCases(string $operation) {}', []],
            'a name that is no call'     => ['$a = [$this, getCases, \'mail.send\'];', []],
            'a source that ends early'   => ['getCases', []],
            'a call that ends early'     => ['getCases(', []],
            'a string that ends early'   => ['getCases(\'mail.send\'', []],
        ];
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = new TemporaryDirectoryFixture();
        $this->parity    = new VectorParity(
            new Checkout(HarnessVectorFixture::getPath('checkouts/valid')),
            new Manifest(HarnessVectorFixture::getPath('manifests/declared.json'))
        );
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->directory->remove();

        parent::tearDown();
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideSources')]
    public function testASourceGivesEachLiteralOperation(string $source, array $expected): void
    {
        file_put_contents("{$this->directory->path}/ATest.php", "<?php\n\n$source\n");

        self::assertSame($expected, $this->parity->getConsumedOperations($this->directory->path));
    }

    public function testEachPhpFileOfTheTreeIsReadInOrderOfTheOperations(): void
    {
        $path = $this->directory->path;

        mkdir("$path/Unit/Mail", recursive: true);
        file_put_contents("$path/ATest.php", '<?php getCases(\'mail.send-all\');');
        file_put_contents("$path/Unit/Mail/BTest.php", '<?php getCases(\'mail.send\');');
        file_put_contents("$path/Unit/notes.md", '<?php getCases(\'mail.log\');');

        self::assertSame(['mail.send', 'mail.send-all'], $this->parity->getConsumedOperations($path));
    }

    public function testASubclassNamesItsOwnConsumerMethods(): void
    {
        $parity = new readonly class(new Checkout(HarnessVectorFixture::getPath('checkouts/valid')), new Manifest(HarnessVectorFixture::getPath('manifests/declared.json'))) extends VectorParity {
            protected const array CONSUMER_METHODS = ['provide'];
        };

        file_put_contents("{$this->directory->path}/ATest.php", '<?php provide(\'mail.send\'); getCases(\'mail.log\');');

        self::assertSame(['mail.send'], $parity->getConsumedOperations($this->directory->path));
    }

    public function testASubclassAddsToTheConsumerMethods(): void
    {
        $parity = new readonly class(new Checkout(HarnessVectorFixture::getPath('checkouts/valid')), new Manifest(HarnessVectorFixture::getPath('manifests/declared.json'))) extends VectorParity {
            protected const array CONSUMER_METHODS = [...parent::CONSUMER_METHODS, 'provide'];
        };

        file_put_contents("{$this->directory->path}/ATest.php", '<?php provide(\'mail.send\'); getCases(\'mail.log\');');

        self::assertSame(['mail.log', 'mail.send'], $parity->getConsumedOperations($this->directory->path));
    }

    public function testAMissingTreeIsADefect(): void
    {
        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage("Cannot read `{$this->directory->path}/absent`: it is not a readable directory");

        $this->parity->getConsumedOperations("{$this->directory->path}/absent");
    }

    public function testAFileThatCannotBeReadIsADefect(): void
    {
        $file = "{$this->directory->path}/ATest.php";

        // No user can read a link to a file that does not exist, and root can read each other file
        symlink("{$this->directory->path}/absent", $file);

        $this->expectException(VectorDefectException::class);
        $this->expectExceptionMessage("Cannot read `$file`: it is not a readable file");

        $this->parity->getConsumedOperations($this->directory->path);
    }
}
