<?php

declare(strict_types=1);

namespace Concrete\Tests\Controller\Backend;

use Concrete\Controller\Backend\Block\Process;
use Concrete\Core\Database\Connection\Connection;
use Concrete\Core\Error\UserMessageException;
use Concrete\Tests\TestCase;

class BlockProcessAliasTest extends TestCase
{
    private function callFind(Connection $db, int $bID, ?int $cID = null)
    {
        $class = new \ReflectionClass(Process::class);
        $controller = $class->newInstanceWithoutConstructor();
        $method = $class->getMethod('findBlockLocation');
        $method->setAccessible(true);

        return $method->invoke($controller, $db, $bID, $cID);
    }

    private function callGetViewable(Connection $db, int $bID)
    {
        $class = new \ReflectionClass(Process::class);
        $controller = $class->newInstanceWithoutConstructor();
        $method = $class->getMethod('getViewableSourceBlock');
        $method->setAccessible(true);

        return $method->invoke($controller, $db, $bID);
    }

    public function testOrphanedLookupIsRestrictedToDestinationPage()
    {
        $db = $this->createMock(Connection::class);
        $db->expects($this->once())
            ->method('fetchAssoc')
            ->with($this->stringContains('AND cID = ?'), [171, 279])
            ->willReturn(false);

        // Block 171 lives on another page: it must not be found on page 279.
        $this->assertNull($this->callFind($db, 171, 279));
    }

    public function testOrphanedLookupOnSamePageReturnsArea()
    {
        $db = $this->createMock(Connection::class);
        $db->method('fetchAssoc')->willReturn(['cID' => '279', 'arHandle' => 'Old Area']);

        $this->assertSame(['cID' => 279, 'arHandle' => 'Old Area'], $this->callFind($db, 50, 279));
    }

    public function testUnrestrictedLookupReturnsOwningCollection()
    {
        $db = $this->createMock(Connection::class);
        $db->expects($this->once())
            ->method('fetchAssoc')
            ->with($this->logicalNot($this->stringContains('AND cID')), [170])
            ->willReturn(['cID' => '150', 'arHandle' => 'Main']);

        $this->assertSame(['cID' => 150, 'arHandle' => 'Main'], $this->callFind($db, 170));
    }

    public function testInvalidBlockIDIsRejectedWithoutQuery()
    {
        $db = $this->createMock(Connection::class);
        $db->expects($this->never())->method('fetchAssoc');

        $this->assertNull($this->callFind($db, 0));
        $this->assertNull($this->callFind($db, -5, 279));
    }

    public function testClipboardBlockWithoutKnownLocationIsDenied()
    {
        $db = $this->createMock(Connection::class);
        $db->expects($this->once())
            ->method('fetchAssoc')
            ->with($this->logicalNot($this->stringContains('AND cID')), [160])
            ->willReturn(false);

        $this->expectException(UserMessageException::class);
        $this->callGetViewable($db, 160);
    }

    public function testClipboardBlockWithInvalidIDIsDenied()
    {
        $db = $this->createMock(Connection::class);
        $db->expects($this->never())->method('fetchAssoc');

        $this->expectException(UserMessageException::class);
        $this->callGetViewable($db, 0);
    }
}