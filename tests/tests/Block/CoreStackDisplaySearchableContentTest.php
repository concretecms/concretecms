<?php

namespace Concrete\Tests\Block;

use Concrete\Block\CoreStackDisplay\Controller;
use Concrete\Core\Page\Collection\Version\Version;
use Concrete\Core\Page\Stack\Stack;
use Concrete\Tests\TestCase;

/**
 * H1-4210295: the stack proxy block must only index the approved (ACTIVE) version of the
 * source stack, never the most recent (possibly unapproved) revision.
 */
class CoreStackDisplaySearchableContentTest extends TestCase
{
    public function testRequestsActiveVersionAndIndexesApprovedContent(): void
    {
        $stack = $this->makeStack(true, 'approved text');
        $controller = new SearchableContentTestController($stack);
        $controller->stID = 123;

        $this->assertSame('approved text', $controller->getSearchableContent());
        $this->assertSame([[123, 'ACTIVE']], $controller->requested);
    }

    public function testStackWithoutApprovedVersionIndexesNothing(): void
    {
        $stack = $this->makeStack(false, 'unapproved secret');
        $controller = new SearchableContentTestController($stack);
        $controller->stID = 123;

        $this->assertSame('', $controller->getSearchableContent());
    }

    public function testMissingStackIndexesNothing(): void
    {
        $controller = new SearchableContentTestController(null);
        $controller->stID = 123;

        $this->assertSame('', $controller->getSearchableContent());
    }

    private function makeStack(bool $approved, string $text)
    {
        $version = $this->createMock(Version::class);
        $version->method('isApproved')->willReturn($approved);

        $instance = new class($text) {
            private $text;

            public function __construct($text)
            {
                $this->text = $text;
            }

            public function getSearchableContent()
            {
                return $this->text;
            }
        };
        $block = new \stdClass();
        $block->instance = $instance;

        $stack = $this->createMock(Stack::class);
        $stack->method('isError')->willReturn(false);
        $stack->method('getVersionObject')->willReturn($version);
        $stack->method('getBlocks')->willReturn([$block]);

        return $stack;
    }
}

class SearchableContentTestController extends Controller
{
    public $requested = [];

    private $stackToReturn;

    public function __construct($stackToReturn)
    {
        $this->stackToReturn = $stackToReturn;
    }

    protected function getStackVersion($stID, $cvID)
    {
        $this->requested[] = [$stID, $cvID];

        return $this->stackToReturn;
    }
}