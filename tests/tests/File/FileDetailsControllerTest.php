<?php

declare(strict_types=1);

namespace Concrete\Tests\File;

use Concrete\Controller\SinglePage\Dashboard\Files\Details;
use Concrete\Core\Entity\File\Version;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RedirectResponse;

defined('C5_EXECUTE') or die('Access Denied.');

class FileDetailsControllerTest extends TestCase
{
    /**
     * @dataProvider invalidSelections
     */
    public function testInvalidSelectionReturnsToFileManager(string $action, array $arguments): void
    {
        $controller = $this->controller();
        $controller->expects(static::never())->method('getFileVersion');
        $controller->expects(static::never())->method('setupPage');
        $controller->expects(static::once())->method('flash')->with('error', static::isType('string'));
        $redirect = new RedirectResponse('/dashboard/files/search');
        $controller->expects(static::once())->method('buildRedirect')->with('/dashboard/files/search')->willReturn($redirect);

        static::assertSame($redirect, $controller->{$action}(...$arguments));
    }

    public static function invalidSelections(): array
    {
        return [
            'no file selected' => ['view', []],
            'file name in place of ID' => ['view', ['photo.jpg']],
            'file ID outside the integer range' => ['view', [(string) PHP_INT_MAX . '0']],
            'invalid preview file' => ['preview_version', ['photo.jpg', 1]],
            'invalid preview version' => ['preview_version', [7, 'draft']],
        ];
    }

    /**
     * @dataProvider validSelections
     */
    public function testSelectedVersionIsDisplayed(string $action, array $arguments, ?int $versionID): void
    {
        $controller = $this->controller();
        $version = $this->createMock(Version::class);
        $controller->expects(static::once())->method('getFileVersion')->with(7, $versionID)->willReturn($version);
        $controller->expects(static::once())->method('setupPage')->with(static::identicalTo($version));
        $controller->expects(static::never())->method('buildRedirect');
        $controller->expects(static::never())->method('flash');
        $controller->{$action}(...$arguments);
    }

    public static function validSelections(): array
    {
        return [
            'file details' => ['view', [7], null],
            'padded file ID' => ['view', ['007'], null],
            'default version' => ['preview_version', ['7'], null],
            'selected version' => ['preview_version', ['007', '02'], 2],
        ];
    }

    private function controller(): Details
    {
        return $this->getMockBuilder(Details::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getFileVersion', 'setupPage', 'flash', 'buildRedirect'])
            ->getMock()
        ;
    }
}
