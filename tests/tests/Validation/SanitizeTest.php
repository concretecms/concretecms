<?php

namespace Concrete\Tests\Validation;

use Concrete\Core\Validation\SanitizeService;
use Concrete\Tests\TestCase;
use Concrete\TestHelpers\Validation\StringableClass;
use Concrete\TestHelpers\Validation\NonStringableClass;

class SanitizeTest extends TestCase
{
    /**
     * @var \Concrete\Core\Validation\SanitizeService
     */
    private static $service;

    public static function setupBeforeClass(): void
    {
        self::$service = new SanitizeService();
    }

    /**
     * @dataProvider provideSanitizeStringCases
     */
    public function testSanitizeString($value, $expected)
    {
        $actual = self::$service->sanitizeString($value);

        $this->assertSame($expected, $actual);
    }

    /**
     * The expected values are the ones of the old implementation of sanitizeString(), which used
     * filter_var($value, FILTER_SANITIZE_STRING, FILTER_FLAG_NO_ENCODE_QUOTES): that filter is
     * deprecated since PHP 8.1.
     */
    public static function provideSanitizeStringCases(): array
    {
        return [
            ['plain text', 'plain text'],
            ["plain text", 'plain text'],
            [false, ''],
            [true, '1'],
            [null, ''],
            [new StringableClass(), StringableClass::class],
            [new NonStringableClass(), false],
            [[], false],
            ['', ''],
            ['Hello world', 'Hello world'],
            [1, '1'],
            [1.2, '1.2'],
            ['Hello <script>world</script>', 'Hello world'],
            ['Hello <script>world', 'Hello world'],
            ['Hello <script world', 'Hello '],
            ["Hello <script\nworld", 'Hello '],
            ["Hello < script\nworld", 'Hello '],
            ["Hello <script\n>world</\nscri\npt>", 'Hello world'],
            ['`x` > "y"', '`x` > "y"'],
            ["Hèllo", "Hèllo"],
            ['H`&llo`', 'H`&llo`'],
        ];
    }
}
