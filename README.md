<p align="center"><a href="https://valkyrja.io" target="_blank">
    <img src="https://raw.githubusercontent.com/valkyrjaio/art/refs/heads/26.x/long-banner/orange/php.png" width="100%">
</a></p>

# Valkyrja Forseti (PHP)

The PHP harness for the test vectors of
[`valkyrjaio/forseti`][forseti url]. A vector states one behavior of Valkyrja as
data, and every language port runs the same vectors.

<p>
    <a href="https://packagist.org/packages/valkyrja/ci-forseti"><img src="https://poser.pugx.org/valkyrja/ci-forseti/v" alt="Latest Stable Version"></a>
    <a href="https://packagist.org/packages/valkyrja/ci-forseti"><img src="https://poser.pugx.org/valkyrja/ci-forseti/require/php" alt="PHP Version Require"></a>
    <a href="https://packagist.org/packages/valkyrja/ci-forseti"><img src="https://poser.pugx.org/valkyrja/ci-forseti/license" alt="License"></a>
    <a href="https://github.com/valkyrjaio/ci-forseti-php/actions/workflows/ci.yml?query=branch%3Amaster"><img src="https://github.com/valkyrjaio/ci-forseti-php/actions/workflows/ci.yml/badge.svg?branch=master" alt="CI Status"></a>
    <a href="https://scrutinizer-ci.com/g/valkyrjaio/ci-forseti-php/?branch=master"><img src="https://scrutinizer-ci.com/g/valkyrjaio/ci-forseti-php/badges/quality-score.png?b=master" alt="Scrutinizer"></a>
    <a href="https://coveralls.io/github/valkyrjaio/ci-forseti-php?branch=master"><img src="https://coveralls.io/repos/github/valkyrjaio/ci-forseti-php/badge.svg?branch=master" alt="Coverage Status" /></a>
    <a href="https://shepherd.dev/github/valkyrjaio/ci-forseti-php"><img src="https://shepherd.dev/github/valkyrjaio/ci-forseti-php/coverage.svg" alt="Psalm Shepherd" /></a>
    <a href="https://sonarcloud.io/summary/new_code?id=valkyrjaio_ci-forseti-php"><img src="https://sonarcloud.io/api/project_badges/measure?project=valkyrjaio_ci-forseti-php&metric=sqale_rating" alt="Maintainability Rating" /></a>
</p>

Installation
------------

```
composer require --dev valkyrja/ci-forseti
```

Usage
-----

A repository that runs the vectors has a `parity.json` at its root. The file
pins a revision of Forseti, and it declares the components that must pass:

```json
{
  "vectors": "0123456789abcdef0123456789abcdef01234567",
  "components": ["container"]
}
```

`VALKYRJA_VECTORS_PATH` names a checkout of Forseti at that revision. The
package reads the checkout, and it never downloads one.

`VectorLoader` gives the cases of one operation. A map whose only key is
`fixture` becomes the path of a copy, so a test can change the file:

```php
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Vector\VectorLoader;

$loader = new VectorLoader(Checkout::fromEnvironment(), new Manifest(__DIR__ . '/parity.json'));

foreach ($loader->getCases('container.manager.child-container.get-service') as $case) {
    // $case->input, and one of $case->expect, $case->throws and $case->fails
}
```

`VectorInput` reads each value of an input as the type that the test needs. A
value of another type is a defect of the test, so a vector that changes its
shape never passes by accident:

```php
use Valkyrja\Forseti\Vector\VectorInput;

$input = VectorInput::map($case->input);

$path   = VectorInput::string($input['path'] ?? null);
$length = VectorInput::optional($input['length'] ?? null, VectorInput::integer(...));
$mode   = VectorInput::name($input['mode'] ?? null, ['READ' => Mode::READ, 'WRITE' => Mode::WRITE]);
```

`VectorRunner` runs one case. It gives the input to your closure, compares the
result with the case, and gives an `Outcome`. It never throws for a case that
does not pass:

```php
use Valkyrja\Forseti\Vector\CodeTrees;
use Valkyrja\Forseti\Vector\VectorInput;
use Valkyrja\Forseti\Vector\VectorRunner;

$runner  = new VectorRunner(new CodeTrees(__DIR__ . '/src', [__DIR__ . '/tests']));
$outcome = $runner->check($case, static fn (mixed $input): mixed => greet(VectorInput::string($input)));
```

`CodeTrees` names your source directory and your test directories. An error of
PHP itself, such as a `DivisionByZeroError`, is a defect of the test when a file
of the tests raised it, and a result of your code when a file of the source did.
PHP raises the error for a wrong argument inside the function that you call, so
a wrong call from a test counts as a result of your code. `VectorInput` gives
each argument the right type.

- `VectorRunner::anyOrder($list)` marks a list whose order does not count.
- `VectorRunner::unsupported($reason)` reports that your code lacks the
  operation.
- The second argument of the constructor gives the shared names of a throwable,
  where they are not the class name.

`runSteps()` runs the steps of an input and gives the result of each one. Your
closure maps each call to your code, and a call that it does not know is a
defect of the test:

```php
use Valkyrja\Forseti\Throwable\Exception\VectorDefectException;
use Valkyrja\Forseti\Vector\Data\VectorStep;

$counter = new Counter();
$outcome = $runner->check($case, static fn (mixed $input): array => $runner->runSteps(
    VectorInput::map($input)['steps'] ?? null,
    static fn (VectorStep $step): mixed => match ($step->call) {
        'add'   => $counter->add(VectorInput::integer($step->args[0] ?? null)),
        'total' => $counter->getTotal(),
        default => throw new VectorDefectException("The test maps no call `$step->call`"),
    }
));
```

A third argument turns the raw result of a step into neutral data.
`runNestedSteps()` runs the steps that an argument of a call holds.

`VectorReporter` is a trait for a test case of PHPUnit. `provideVectors()` gives
the rows of a data provider, and `assertVector()` runs one case:

```php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Vector\CodeTrees;
use Valkyrja\Forseti\Vector\Data\VectorCase;
use Valkyrja\Forseti\Vector\Trait\VectorReporter;
use Valkyrja\Forseti\Vector\VectorInput;
use Valkyrja\Forseti\Vector\VectorLoader;
use Valkyrja\Forseti\Vector\VectorRunner;

final class GreeterTest extends TestCase
{
    use VectorReporter;

    public static function provideGreetings(): array
    {
        return self::provideVectors('sample.greeter.greet');
    }

    #[DataProvider('provideGreetings')]
    public function testGreet(VectorCase $case): void
    {
        self::assertVector($case, static fn (mixed $input): mixed => greet(VectorInput::string($input)));
    }

    protected static function getVectorLoader(): VectorLoader
    {
        return new VectorLoader(Checkout::fromEnvironment(), new Manifest(__DIR__ . '/../parity.json'));
    }

    protected static function getVectorRunner(): VectorRunner
    {
        return new VectorRunner(new CodeTrees(__DIR__ . '/../src', [__DIR__]));
    }
}
```

Name the parameter of the test `$case`, because each row has that key. A gap
and a skip mark the test as incomplete. A failure and a defect fail it.
`assertOutcome()` reports an outcome of `VectorParity` in the same way.

`VectorParity` checks the repository itself. Each check gives an `Outcome`, and
it never throws for a check that does not pass:

- `pinnedRevision()`: the checkout is at the pinned revision, with no local
  change.
- `knownComponents()` and `knownAdapters()`: Forseti has vectors for each
  component and each adapter that `parity.json` declares.
- `consumers()`: the tests use each operation of a component. An undeclared
  component is a gap, and an operation of an undeclared adapter does not count.
  The check takes the list of the operations that the tests use, and
  `getConsumedOperations()` reads that list from the source of the tests.

```php
use Valkyrja\Forseti\Checkout\Checkout;
use Valkyrja\Forseti\Manifest\Manifest;
use Valkyrja\Forseti\Vector\VectorParity;

$parity  = new VectorParity(Checkout::fromEnvironment(), new Manifest(__DIR__ . '/parity.json'));
$outcome = $parity->pinnedRevision();

// $outcome->status is an OutcomeStatus, and $outcome->message gives the reason

$outcome = $parity->consumers('container', $parity->getConsumedOperations(__DIR__ . '/tests'));
```

Write the operation as a literal string, as the first argument and without its
name. An operation in a constant or a variable does not count. Where your tests
load the cases through a method of your own, name that method in
`CONSUMER_METHODS` in a subclass of `VectorParity`. The list replaces the default
one, so start from the default list:

```php
VectorCases::provide('container.manager.child-container.get-service');

readonly class AppVectorParity extends VectorParity
{
    protected const array CONSUMER_METHODS = [...parent::CONSUMER_METHODS, 'provide'];
}
```

A `VectorDefectException` reports a manifest, a checkout or a vector file that
is not valid, and a test file or a test directory that cannot be read.
[`TEST_VECTOR_HARNESS.md`][harness url] holds the full rules.

Versioning and Release Process
------------------------------

This package follows [semantic versioning][semantic versioning url] with a
major release every year, and support for each major version for 2 years
from the date of release.

For more information see our
[Versioning and Release Process documentation][Versioning and Release Process url].

Contributing
------------

This package is an open-source, community-driven project.

See [`CONTRIBUTING.md`][contributing url] for the submission process and
[`VOCABULARY.md`][vocabulary url] for the terminology used across Valkyrja.

Security Issues
---------------

If you discover a security vulnerability, please follow our
[disclosure procedure][security vulnerabilities url].

License
-------

This package is open-source software licensed under the
[MIT license][MIT license url]. See [`LICENSE.md`](./LICENSE.md).

[forseti url]: https://github.com/valkyrjaio/forseti
[harness url]: https://github.com/valkyrjaio/architecture/blob/master/convention/TEST_VECTOR_HARNESS.md
[vocabulary url]: https://github.com/valkyrjaio/.github/blob/26.x/VOCABULARY.md
[contributing url]: https://github.com/valkyrjaio/.github/blob/26.x/CONTRIBUTING.md
[security vulnerabilities url]: https://github.com/valkyrjaio/.github/blob/26.x/SECURITY.md
[Versioning and Release Process url]: https://github.com/valkyrjaio/valkyrja-php/blob/26.x/src/Valkyrja/VERSIONING_AND_RELEASE_PROCESS.md
[semantic versioning url]: https://semver.org/
[MIT license url]: https://opensource.org/licenses/MIT
