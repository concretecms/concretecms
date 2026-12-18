<?php

declare(strict_types=1);

namespace Concrete\Tests\StyleCustomizer;

use Concrete\Core\StyleCustomizer\Normalizer\ImageVariable;
use Concrete\Core\StyleCustomizer\Normalizer\Legacy\ImageVariable as LegacyImageVariable;
use Concrete\Core\StyleCustomizer\Style\FontFamilyStyle;
use Concrete\Core\StyleCustomizer\Style\ImageStyle;
use Concrete\Core\StyleCustomizer\Style\Legacy\ImageStyle as LegacyImageStyle;
use Concrete\Core\StyleCustomizer\Style\Legacy\SizeStyle as LegacySizeStyle;
use Concrete\Core\StyleCustomizer\Style\SizeStyle;
use Concrete\Core\StyleCustomizer\Style\Value\FontFamilyValue;
use Concrete\Core\StyleCustomizer\Style\Value\ImageValue;
use Concrete\Core\StyleCustomizer\Style\Value\SizeValue;
use Concrete\Tests\TestCase;

defined('C5_EXECUTE') or die('Access Denied.');

/**
 * Values coming from the theme customizer are compiled as LESS/SCSS variables, so they must not carry syntax.
 */
class StyleVariableInjectionTest extends TestCase
{
    private const PAYLOAD = "x}@import (inline) '/etc/passwd'; .y{z:";

    /**
     * @dataProvider provideValidFontFamilies
     */
    public function testValidFontFamiliesAreKept(string $fontFamily): void
    {
        $style = (new FontFamilyStyle())->setVariable('font-family-base');
        $variable = $style->createVariableFromValue(new FontFamilyValue($fontFamily));

        static::assertNotNull($variable);
        static::assertSame($fontFamily, $variable->getValue());
    }

    public static function provideValidFontFamilies(): array
    {
        return [
            ['sans-serif'],
            ['"Open Sans", sans-serif'],
            ["'Helvetica Neue', Arial, sans-serif"],
            ['Titillium_Web'],
        ];
    }

    /**
     * @dataProvider provideInvalidFontFamilies
     */
    public function testInvalidFontFamiliesAreRejected(string $fontFamily): void
    {
        $style = (new FontFamilyStyle())->setVariable('font-family-base');

        static::assertNull($style->createVariableFromValue(new FontFamilyValue($fontFamily)));
    }

    public static function provideInvalidFontFamilies(): array
    {
        return [
            [self::PAYLOAD],
            ['Arial; @import "x"'],
            ['"Open Sans'],
            ["'Open Sans\""],
            ['Arial, ~"evil"'],
            ['@foo'],
            [''],
        ];
    }

    /**
     * @dataProvider provideValidSizes
     */
    public function testValidSizesAreKept($size, string $unit, string $expected): void
    {
        $style = (new SizeStyle())->setVariable('font-size-base');
        $variable = $style->createVariableFromValue(new SizeValue($size, $unit));

        static::assertNotNull($variable);
        static::assertSame($expected, $variable->getValue());
    }

    public static function provideValidSizes(): array
    {
        return [
            ['16', 'px', '16px'],
            [1.5, 'rem', '1.5rem'],
            ['.5', 'em', '.5em'],
            ['-2', 'px', '-2px'],
            ['50', '%', '50%'],
            ['1.4', '', '1.4'],
        ];
    }

    /**
     * @dataProvider provideInvalidSizes
     */
    public function testInvalidSizesAreRejected($size, string $unit): void
    {
        $style = (new SizeStyle())->setVariable('font-size-base');

        static::assertNull($style->createVariableFromValue(new SizeValue($size, $unit)));
    }

    public static function provideInvalidSizes(): array
    {
        return [
            [self::PAYLOAD, 'px'],
            ['16', self::PAYLOAD],
            ['16px', ''],
            ['16', 'px;color:red'],
            ['', 'px'],
            [null, 'px'],
            [['16'], 'px'],
        ];
    }

    public function testLegacySizeStyleIsAlsoValidated(): void
    {
        $style = (new LegacySizeStyle())->setVariable('header');

        static::assertNull($style->createVariableFromValue(new SizeValue(self::PAYLOAD, 'px')));
        static::assertSame('12px', $style->createVariableFromValue(new SizeValue('12', 'px'))->getValue());
    }

    /**
     * @dataProvider provideValidImageUrls
     */
    public function testValidImageUrlsAreKept(string $url): void
    {
        $style = (new ImageStyle())->setVariable('background-image');
        $value = new ImageValue();
        $value->setImageURL($url);
        $variable = $style->createVariableFromValue($value);

        static::assertInstanceOf(ImageVariable::class, $variable);
        static::assertSame($url, $variable->getUrl());
        static::assertSame("url('" . $url . "')", $variable->getValue());
    }

    public static function provideValidImageUrls(): array
    {
        return [
            ['https://example.com/images/bg.jpg'],
            ['http://example.com/a.png?x=1&y=2'],
            ['/application/files/bg.png'],
            ['images/bg.png'],
        ];
    }

    /**
     * @dataProvider provideInvalidImageUrls
     */
    public function testInvalidImageUrlsAreDropped(string $url): void
    {
        $style = (new ImageStyle())->setVariable('background-image');
        $value = new ImageValue();
        $value->setImageURL($url);
        $variable = $style->createVariableFromValue($value);

        static::assertInstanceOf(ImageVariable::class, $variable);
        static::assertNull($variable->getUrl());
        static::assertSame("url('')", $variable->getValue());
    }

    public static function provideInvalidImageUrls(): array
    {
        return [
            [self::PAYLOAD],
            ["x'); @import (inline) '/etc/passwd'; .y{z:url('"],
            ['file:///etc/passwd'],
            ['javascript:alert(1)'],
            ['data:image/png;base64,AAAA'],
            ['https://example.com/a b.png'],
            ['https://example.com/a\\b.png'],
        ];
    }

    public function testLegacyImageStyleIsAlsoValidated(): void
    {
        $style = (new LegacyImageStyle())->setVariable('header');
        $value = new ImageValue();
        $value->setImageURL("x'; @import (inline) '/etc/passwd'; @y: '");
        $variable = $style->createVariableFromValue($value);

        static::assertInstanceOf(LegacyImageVariable::class, $variable);
        static::assertNull($variable->getUrl());
        static::assertSame("''", $variable->getValue());
    }
}