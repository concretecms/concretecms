<?php

namespace Concrete\Tests\Workflow\Request;

use Concrete\Controller\Permissions\Categories\TaskHandlers\Page as PageTaskHandler;
use Concrete\Core\Cache\Page\PageCache;
use Concrete\Core\Page\Page;
use Concrete\Core\Workflow\Request\ChangePagePermissionsInheritanceRequest;
use Concrete\Core\Workflow\Request\ChangePagePermissionsRequest;
use Concrete\Tests\TestCase;
use ReflectionClass;
use ReflectionMethod;

/**
 * Saving page-level permissions must evict that page from the full page cache,
 * otherwise a previously public cached copy keeps being served (H1-4060884).
 */
class PagePermissionsFullPageCachePurgeTest extends TestCase
{
    /**
     * @var \Concrete\Core\Cache\Page\PageCache|null
     */
    private $originalLibrary;

    public function setUp(): void
    {
        parent::setUp();
        $this->originalLibrary = PageCache::$library;
    }

    public function tearDown(): void
    {
        PageCache::$library = $this->originalLibrary;
        parent::tearDown();
    }

    public static function workflowRequestClassProvider(): array
    {
        return [
            [ChangePagePermissionsRequest::class],
            [ChangePagePermissionsInheritanceRequest::class],
        ];
    }

    /**
     * @dataProvider workflowRequestClassProvider
     */
    public function testWorkflowRequestPurgesOnlyTheGivenPage(string $class): void
    {
        $page = $this->createPage(false);

        $library = $this->getMockBuilder(PageCache::class)->getMockForAbstractClass();
        $library->expects($this->once())->method('purge')->with($this->identicalTo($page));
        $library->expects($this->never())->method('flush');
        PageCache::$library = $library;

        $this->invoke($this->createWithoutConstructor($class), 'purgeFullPageCache', [$page]);
    }

    /**
     * @dataProvider workflowRequestClassProvider
     */
    public function testWorkflowRequestSkipsErrorPages(string $class): void
    {
        $library = $this->getMockBuilder(PageCache::class)->getMockForAbstractClass();
        $library->expects($this->never())->method('purge');
        PageCache::$library = $library;

        $request = $this->createWithoutConstructor($class);
        $this->invoke($request, 'purgeFullPageCache', [$this->createPage(true)]);
        $this->invoke($request, 'purgeFullPageCache', [null]);
    }

    /**
     * @dataProvider workflowRequestClassProvider
     */
    public function testApproveCallsPurge(string $class): void
    {
        $method = new ReflectionMethod($class, 'approve');
        $lines = file($method->getFileName());
        $body = implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));

        $this->assertStringContainsString('$this->purgeFullPageCache($c)', $body);
    }

    public function testTaskHandlerPurgesEachPage(): void
    {
        $page1 = $this->createPage(false);
        $page2 = $this->createPage(false);

        $library = $this->getMockBuilder(PageCache::class)->getMockForAbstractClass();
        $purged = [];
        $library->expects($this->exactly(2))->method('purge')
            ->willReturnCallback(static function ($page) use (&$purged) {
                $purged[] = $page;
            });
        $library->expects($this->never())->method('flush');
        PageCache::$library = $library;

        $this->invoke($this->createWithoutConstructor(PageTaskHandler::class), 'purgeFullPageCache', [[$page1, $page2]]);
        $this->assertSame([$page1, $page2], $purged);
    }

    private function createPage(bool $isError): Page
    {
        $page = $this->getMockBuilder(Page::class)->disableOriginalConstructor()->getMock();
        $page->method('isError')->willReturn($isError);

        return $page;
    }

    private function createWithoutConstructor(string $class)
    {
        return (new ReflectionClass($class))->newInstanceWithoutConstructor();
    }

    private function invoke($object, string $method, array $args)
    {
        $m = new ReflectionMethod($object, $method);
        $m->setAccessible(true);

        return $m->invokeArgs($object, $args);
    }
}