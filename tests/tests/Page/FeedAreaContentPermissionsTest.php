<?php

namespace Concrete\Tests\Page;

use Concrete\Core\Area\Area;
use Concrete\Core\Block\Block;
use Concrete\Core\Entity\Page\Feed;
use Concrete\Core\Http\Request;
use Concrete\Core\Page\Page;
use Concrete\Tests\TestCase;

/**
 * Regression test for H1-4187905: an RSS feed pulling content from an area rendered every
 * block of that area, ignoring the View Area / View Block permissions that normal page
 * rendering (Area::display()) enforces, leaking members-only content to anonymous readers.
 */
class FeedAreaContentPermissionsTest extends TestCase
{
    public function tearDown(): void
    {
        Request::getInstance()->clearCurrentPage();
        parent::tearDown();
    }

    public function testRestrictedAreaIsNotRenderedAndBlocksAreNotChecked(): void
    {
        $blocks = [$this->createBlock(), $this->createBlock()];
        $feed = $this->createFeed($this->createArea($blocks), ['view_area' => false, 'view_block' => true]);

        $content = $feed->publicGetPageFeedContent($this->createPage());

        $this->assertSame('', $content);
        $this->assertSame(['view_area'], $feed->checkedHandles);
    }

    public function testRestrictedBlocksAreSkipped(): void
    {
        $blocks = [$this->createBlock(), $this->createBlock()];
        $feed = $this->createFeed($this->createArea($blocks), ['view_area' => true, 'view_block' => false]);

        $content = $feed->publicGetPageFeedContent($this->createPage());

        // Rendering a (mocked) block would fail, so reaching here with empty output proves
        // that no restricted block was passed to BlockView.
        $this->assertSame('', $content);
        $this->assertSame(['view_area', 'view_block', 'view_block'], $feed->checkedHandles);
        $this->assertSame($blocks, array_slice($feed->checkedObjects, 1));
    }

    public function testPermissionsAreNotCheckedWhenFeedIgnoresPermissions(): void
    {
        $feed = $this->createFeed($this->createArea([]), ['view_area' => false, 'view_block' => false]);
        $feed->ignorePermissions();

        $content = $feed->publicGetPageFeedContent($this->createPage());

        $this->assertSame('', $content);
        $this->assertSame([], $feed->checkedHandles);
    }

    private function createFeed(Area $area, array $decisions)
    {
        $feed = new class() extends Feed {
            public $area;
            public $decisions = [];
            public $checkedHandles = [];
            public $checkedObjects = [];

            public function publicGetPageFeedContent(Page $p)
            {
                return $this->getPageFeedContent($p);
            }

            protected function getFeedAreaObject()
            {
                return $this->area;
            }

            protected function canGuestViewFeedObject($permissionKeyHandle, $object)
            {
                $this->checkedHandles[] = $permissionKeyHandle;
                $this->checkedObjects[] = $object;

                return $this->decisions[$permissionKeyHandle];
            }
        };
        $feed->area = $area;
        $feed->decisions = $decisions;
        $feed->displayAreaContent('Main');

        return $feed;
    }

    private function createArea(array $blocks): Area
    {
        $area = $this->getMockBuilder(Area::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getAreaBlocksArray'])
            ->getMock();
        $area->method('getAreaBlocksArray')->willReturn($blocks);

        return $area;
    }

    private function createBlock(): Block
    {
        return $this->getMockBuilder(Block::class)
            ->disableOriginalConstructor()
            ->getMock();
    }

    private function createPage(): Page
    {
        $page = $this->getMockBuilder(Page::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getAttribute'])
            ->getMock();
        $page->method('getAttribute')->willReturn(null);

        return $page;
    }
}