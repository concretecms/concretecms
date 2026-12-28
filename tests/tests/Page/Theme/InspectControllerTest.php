<?php

declare(strict_types=1);

namespace Concrete\Tests\Page\Theme;

use Concrete\Controller\SinglePage\Dashboard\Pages\Themes\Inspect;
use Concrete\Core\Cache\Level\RequestCache;
use Concrete\Core\Page\Theme\File;
use Concrete\Core\Page\Theme\Theme;
use Concrete\Tests\TestCase;
use Symfony\Component\HttpFoundation\RedirectResponse;

defined('C5_EXECUTE') or die('Access Denied.');

class InspectControllerTest extends TestCase
{
    private const REQUEST_CACHE = 'cache/request';

    private $previousRequestCache;

    private $controller;

    public function setUp(): void
    {
        parent::setUp();
        $this->previousRequestCache = app()->make(self::REQUEST_CACHE);
        app()->instance(self::REQUEST_CACHE, new RequestCache());
        $this->controller = $this->createPartialMock(Inspect::class, ['buildRedirect']);
        $this->controller->setApplication(app());
    }

    public function tearDown(): void
    {
        app()->instance(self::REQUEST_CACHE, $this->previousRequestCache);
        parent::tearDown();
    }

    /**
     * @dataProvider missingThemeIds
     */
    public function testMissingThemeRedirectsToThemeList($id, $message = false): void
    {
        if ($id) {
            $this->cacheTheme($id, null);
        }
        $response = new RedirectResponse('/dashboard/pages/themes/');
        $this->controller->expects(static::once())->method('buildRedirect')->with('/dashboard/pages/themes/')->willReturn($response);

        static::assertSame($response, $this->controller->view($id, $message));
        static::assertSame([], $this->controller->getSets());
    }

    public static function missingThemeIds(): array
    {
        return [
            'missing ID' => [null],
            'zero' => [0],
            'zero in URL' => ['0'],
            'negative' => [-1],
            'text' => ['not-an-id'],
            'unknown ID' => [2147483647],
            'missing after install' => [7, 'install'],
            'missing after activation' => [7, 'activate'],
        ];
    }

    /**
     * @dataProvider existingThemeMessages
     */
    public function testExistingThemeDisplaysFiles($message, $expected): void
    {
        $theme = $this->createMock(Theme::class);
        $files = [new File()];
        $theme->expects(static::once())->method('getFilesInTheme')->willReturn($files);
        $this->cacheTheme(7, $theme);
        $controller = $this->controller;
        $controller->expects(static::never())->method('buildRedirect');

        static::assertNull($controller->view(7, $message));
        static::assertSame($theme, $controller->get('pageTheme'));
        static::assertSame(7, $controller->get('pThemeID'));
        static::assertSame($files, $controller->get('files'));
        static::assertTrue($controller->get('disableThirdLevelNav'));
        if ($expected === null) {
            static::assertArrayNotHasKey('message', $controller->getSets());
        } else {
            static::assertStringStartsWith($expected, $controller->get('message'));
        }
    }

    public static function existingThemeMessages(): array
    {
        return [
            'inspection' => [false, null],
            'installation message' => ['install', 'Theme installed.'],
            'activation message' => ['activate', 'Theme activated.'],
        ];
    }

    private function cacheTheme($id, ?Theme $theme): void
    {
        $cache = app(self::REQUEST_CACHE);
        $cache->save($cache->getItem('/PageTheme/' . $id)->set($theme));
    }
}
