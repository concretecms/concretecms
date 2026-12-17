<?php

declare(strict_types=1);

namespace Concrete\Tests\Controller\Backend;

use Concrete\Controller\Backend\Block\Process;
use Concrete\Core\Database\Connection\Connection;
use Concrete\Core\Error\UserMessageException;
use Concrete\Tests\TestCase;

class BlockProcessCopyTest extends TestCase
{
    private function getCopySource(): string
    {
        $method = new \ReflectionMethod(Process::class, 'copy');
        $lines = file($method->getFileName());

        return implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
    }

    public function testCopyAuthorizesSourceBlockBeforeAddingToClipboard()
    {
        $source = $this->getCopySource();
        $checkPos = strpos($source, 'getViewableSourceBlock(');
        $addPos = strpos($source, '->add($b)');

        $this->assertNotFalse($checkPos, 'copy() must check that the source block is viewable in its real context');
        $this->assertNotFalse($addPos);
        $this->assertLessThan($addPos, $checkPos, 'The source block must be authorized before it is added to the clipboard');
    }

    public function testCopyOfBlockWithoutKnownLocationIsDenied()
    {
        $db = $this->createMock(Connection::class);
        $db->expects($this->once())
            ->method('fetchAssoc')
            ->with($this->logicalNot($this->stringContains('AND cID')), [22])
            ->willReturn(false);

        $class = new \ReflectionClass(Process::class);
        $controller = $class->newInstanceWithoutConstructor();
        $method = $class->getMethod('getViewableSourceBlock');
        $method->setAccessible(true);

        $this->expectException(UserMessageException::class);
        $method->invoke($controller, $db, 22);
    }
}