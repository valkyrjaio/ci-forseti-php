<?php

declare(strict_types=1);

/*
 * This file is part of the Valkyrja Forseti package.
 *
 * Copyright (c) 2016-present Melech Mizrachi
 *
 * Released under the MIT License. See LICENSE.md for details.
 */

namespace Valkyrja\Forseti\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Valkyrja\Forseti\Outcome\Enum\OutcomeStatus;
use Valkyrja\Forseti\Support\ValueText;
use Valkyrja\Forseti\Tests\Abstract\ForsetiTestCase;
use Valkyrja\Forseti\Vector\Data\AnyOrderList;

use function range;

use const INF;

final class ValueTextTest extends ForsetiTestCase
{
    /**
     * @return array<string, array{value: mixed, text: string}>
     */
    public static function provideValues(): array
    {
        return [
            'null'                  => ['value' => null, 'text' => 'null'],
            'a number'              => ['value' => 1, 'text' => '1'],
            'an unescaped text'     => ['value' => "é/\u{2028}", 'text' => "\"é/\u{2028}\""],
            'an escaped text'       => ['value' => "\"\\\n", 'text' => '"\"\\\\\n"'],
            'a list in its order'   => ['value' => range(10, 0), 'text' => '[10,9,8,7,6,5,4,3,2,1,0]'],
            'the keys of each map'  => ['value' => ['b' => [['d' => 1, 'c' => 2]], 'B' => 3, '10' => 4, '9' => 5], 'text' => '{"10":4,"9":5,"B":3,"b":[{"c":2,"d":1}]}'],
            'a map with digit keys' => ['value' => ['1' => 'a', '0' => ['2' => 1, '0' => 2, '1' => 3]], 'text' => '{"0":{"0":2,"1":3,"2":1},"1":"a"}'],
            'an empty map'          => ['value' => [], 'text' => '[]'],
            'an object'             => ['value' => ['a' => new stdClass()], 'text' => '{"a":<stdClass>}'],
            'an enum case'          => ['value' => OutcomeStatus::PASS, 'text' => '<Valkyrja\Forseti\Outcome\Enum\OutcomeStatus>'],
            'a marked list'         => ['value' => new AnyOrderList([2, 1]), 'text' => '[2,1]'],
            'an endless number'     => ['value' => INF, 'text' => '<float>'],
            'a text in no encoding' => ['value' => "a\xFF", 'text' => "\"a\u{FFFD}\""],
        ];
    }

    #[DataProvider('provideValues')]
    public function testTheTextOfAValue(mixed $value, string $text): void
    {
        self::assertSame($text, ValueText::fromValue($value));
    }
}
