<?php

namespace Concrete\Tests\Page\Search;

use Concrete\Core\Area\Area;
use Concrete\Core\Block\BlockType\BlockType;
use Concrete\Core\Entity\Block\BlockType\BlockType as BlockTypeEntity;
use Concrete\Core\Page\Page;
use Concrete\Core\Page\Search\IndexedSearch;
use Concrete\Core\Page\Type\Type as PageType;
use Concrete\TestHelpers\Page\PageTestCase;

class IndexedSearchGuestVisibilityTest extends PageTestCase
{
    public function testBlocksHiddenFromGuestsAreNotIndexed()
    {
        $bt = BlockType::getByHandle('content');
        if ($bt === null) {
            $bt = BlockType::installBlockType('content');
        }
        $home = Page::getByID(Page::getHomePageID());
        $page = $home->add(PageType::getByID(1), ['cName' => 'Guest Visibility Index Test'])->getVersionToModify();
        $area = (new Area(''))->create($page, 'Main');
        $page->addBlock($bt, $area, ['content' => 'PUBLIC_MARKER']);
        $privateBlock = $page->addBlock($bt, $area, ['content' => 'PRIVATE_MARKER']);
        $privateBlockID = $privateBlock->getBlockID();

        $indexer = $this->getMockBuilder(IndexedSearch::class)
            ->onlyMethods(['canGuestsViewBlock'])
            ->getMock();
        $indexer->method('canGuestsViewBlock')->willReturnCallback(
            static function ($b) use ($privateBlockID) {
                return (int) $b->getBlockID() !== (int) $privateBlockID;
            }
        );

        $content = $indexer->getBodyContentFromPage($page);
        $this->assertStringContainsString('PUBLIC_MARKER', $content);
        $this->assertStringNotContainsString('PRIVATE_MARKER', $content);
    }

    protected function getTables()
    {
        return array_merge(parent::getTables(), [
            'Blocks',
            'CollectionVersionBlocksOutputCache',
        ]);
    }

    protected function getEntityClassNames(): array
    {
        return array_merge(parent::getEntityClassNames(), [
            BlockTypeEntity::class,
        ]);
    }
}