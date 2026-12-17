<?php

namespace Concrete\Tests\Page\Sitemap;

use Concrete\Core\Page\Page;
use Concrete\Core\Page\Sitemap\DragRequestData;
use Concrete\Tests\TestCase;

/**
 * Regression test for H1-4293904: copying a page together with its children only authorized
 * the dragged root page, so restricted descendants (and descendants of forbidden page types)
 * were copied without any permission check.
 */
class DragRequestDataCopyAllTest extends TestCase
{
    public function testAllowedDescendantsCanBeCopied(): void
    {
        $data = $this->buildTree([], false);

        $this->assertSame('', $data->publicWhyCantCopyDescendants());
    }

    public function testUnreadableDescendantIsRefused(): void
    {
        $data = $this->buildTree([2 => ['canRead' => false]], false);

        $error = $data->publicWhyCantCopyDescendants();

        $this->assertNotSame('', $error);
        $this->assertStringContainsString('Restricted', $error);
    }

    public function testNotCopyableDescendantIsRefused(): void
    {
        $data = $this->buildTree([2 => ['canMoveOrCopyPage' => false]], false);

        $error = $data->publicWhyCantCopyDescendants();

        $this->assertNotSame('', $error);
        $this->assertStringContainsString('Restricted', $error);
    }

    public function testDescendantWhosePageTypeCantBeAddedUnderItsParentIsRefused(): void
    {
        // Page 3 (Grandchild) lives under page 2 (Restricted): forbid adding subpages under page 2.
        $data = $this->buildTree([2 => ['canAddSubpage' => false]], false);

        $error = $data->publicWhyCantCopyDescendants();

        $this->assertNotSame('', $error);
        $this->assertStringContainsString('Grandchild', $error);
        $this->assertContains(2, $data->addSubpageCheckedOn);
    }

    public function testFirstLevelChildrenAreCheckedAgainstDestinationWhenCopyingChildrenOnly(): void
    {
        $data = $this->buildTree([99 => ['canAddSubpage' => false]], true);

        $error = $data->publicWhyCantCopyDescendants();

        $this->assertNotSame('', $error);
        $this->assertStringContainsString('Destination', $error);
        $this->assertSame([99], $data->addSubpageCheckedOn);
    }

    public function testFirstLevelChildrenAreCheckedAgainstSourceRootWhenCopyingWholeTree(): void
    {
        $data = $this->buildTree([], false);

        $data->publicWhyCantCopyDescendants();

        $this->assertSame([1, 2], $data->addSubpageCheckedOn);
    }

    /**
     * Tree: 1 (Root) -> 2 (Restricted) -> 3 (Grandchild). Destination: 99.
     */
    private function buildTree(array $permissionOverrides, bool $copyChildrenOnly)
    {
        $pages = [
            1 => $this->createPage(1, 'Root'),
            2 => $this->createPage(2, 'Restricted'),
            3 => $this->createPage(3, 'Grandchild'),
            99 => $this->createPage(99, 'Destination'),
        ];
        $permissions = [];
        foreach (array_keys($pages) as $cID) {
            $permissions[$cID] = ($permissionOverrides[$cID] ?? []) + [
                'canRead' => true,
                'canMoveOrCopyPage' => true,
                'canAddSubpage' => true,
                'canAddExternalLink' => true,
            ];
        }

        $data = new class() extends DragRequestData {
            public $pages = [];
            public $permissions = [];
            public $rows = [];
            public $addSubpageCheckedOn = [];

            public function __construct()
            {
            }

            public function setUp(Page $destination, array $originalPages, bool $copyChildrenOnly)
            {
                $this->destinationPage = $destination;
                $this->originalPages = $originalPages;
                $this->isCopyChildrenOnly = $copyChildrenOnly;
            }

            public function publicWhyCantCopyDescendants()
            {
                return $this->whyCantCopyDescendants();
            }

            protected function getDescendantPageRows(Page $originalPage)
            {
                return $this->rows[$originalPage->getCollectionID()];
            }

            protected function getPageByID($cID)
            {
                return $this->pages[$cID] ?? null;
            }

            protected function getPageChecker($page)
            {
                $cID = $page->getCollectionID();
                $permissions = $this->permissions[$cID];
                $owner = $this;

                return new class($cID, $permissions, $owner) {
                    private $cID;
                    private $permissions;
                    private $owner;

                    public function __construct($cID, $permissions, $owner)
                    {
                        $this->cID = $cID;
                        $this->permissions = $permissions;
                        $this->owner = $owner;
                    }

                    public function canRead()
                    {
                        return $this->permissions['canRead'];
                    }

                    public function canMoveOrCopyPage()
                    {
                        return $this->permissions['canMoveOrCopyPage'];
                    }

                    public function canAddSubpage($type = null)
                    {
                        $this->owner->addSubpageCheckedOn[] = $this->cID;

                        return $this->permissions['canAddSubpage'];
                    }

                    public function canAddExternalLink()
                    {
                        return $this->permissions['canAddExternalLink'];
                    }
                };
            }
        };
        $data->pages = $pages;
        $data->permissions = $permissions;
        $data->rows = [
            1 => [
                ['cID' => 2, 'cDisplayOrder' => 0, 'cParentID' => 1, 'level' => 1, 'total' => 1],
                ['cID' => 3, 'cDisplayOrder' => 0, 'cParentID' => 2, 'level' => 2, 'total' => 0],
            ],
        ];
        $data->setUp($pages[99], [$pages[1]], $copyChildrenOnly);

        return $data;
    }

    private function createPage(int $cID, string $name): Page
    {
        $page = $this->getMockBuilder(Page::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getCollectionID', 'getCollectionName', 'isError', 'isExternalLink', 'getPageTypeObject'])
            ->getMock();
        $page->method('getCollectionID')->willReturn($cID);
        $page->method('getCollectionName')->willReturn($name);
        $page->method('isError')->willReturn(false);
        $page->method('isExternalLink')->willReturn(false);
        $page->method('getPageTypeObject')->willReturn(null);

        return $page;
    }
}