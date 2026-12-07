<?php

namespace Concrete\Tests\Block;

use Concrete\Block\Breadcrumbs\Controller;
use Concrete\Core\Http\Request;
use Concrete\Core\Page\Page;
use Concrete\Tests\TestCase;
use Mockery as M;

/**
 * Regression test for #12797: with block output caching enabled, a Breadcrumbs block rendered
 * through an alias page showed the original page's trail, because the alias shares the original
 * page's collection (and therefore its block output cache entry).
 */
class BreadcrumbsControllerCacheTest extends TestCase
{
    /** @var Page|null */
    private $previousPage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousPage = Request::getInstance()->getCurrentPage();
    }

    protected function tearDown(): void
    {
        $request = Request::getInstance();
        if ($this->previousPage instanceof Page) {
            $request->setCurrentPage($this->previousPage);
        } else {
            $request->clearCurrentPage();
        }
        parent::tearDown();
    }

    public function testCachesOnRegularPageWhenIgnoringPermissions(): void
    {
        $this->setCurrentPage(false);
        $controller = $this->createController(true);

        $this->assertTrue($controller->cacheBlockOutput());
    }

    public function testDoesNotCacheOnAliasPage(): void
    {
        $this->setCurrentPage(true);
        $controller = $this->createController(true);

        $this->assertFalse($controller->cacheBlockOutput());
    }

    public function testDoesNotCacheWhenNotIgnoringPermissions(): void
    {
        $this->setCurrentPage(false);
        $controller = $this->createController(false);

        $this->assertFalse($controller->cacheBlockOutput());
    }

    public function testAliasCheckIsEvaluatedPerRequestedPage(): void
    {
        $controller = $this->createController(true);

        $this->setCurrentPage(false);
        $this->assertTrue($controller->cacheBlockOutput());

        $this->setCurrentPage(true);
        $this->assertFalse($controller->cacheBlockOutput());

        $this->setCurrentPage(false);
        $this->assertTrue($controller->cacheBlockOutput());
    }

    private function createController(bool $ignorePermission): Controller
    {
        $controller = new Controller();
        $controller->ignorePermission = $ignorePermission;

        return $controller;
    }

    private function setCurrentPage(bool $isAlias): void
    {
        $page = M::mock(Page::class);
        $page->shouldReceive('isError')->andReturn(false);
        $page->shouldReceive('isAliasPage')->andReturn($isAlias);
        Request::getInstance()->setCurrentPage($page);
    }
}