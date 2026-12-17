<?php

declare(strict_types=1);

namespace Concrete\Tests\Controller\Backend;

use Concrete\Controller\Backend\Board\Instance as InstanceController;
use Concrete\Core\Entity\Board\Instance as InstanceEntity;
use Concrete\Core\Entity\Board\InstanceSlot;
use Concrete\Core\Entity\Board\InstanceSlotRule;
use Concrete\Tests\TestCase;
use Doctrine\Common\Collections\ArrayCollection;

class BoardInstancePinSlotTest extends TestCase
{
    private function callContains(InstanceEntity $instance, $bID): bool
    {
        $class = new \ReflectionClass(InstanceController::class);
        $controller = $class->newInstanceWithoutConstructor();
        $method = $class->getMethod('instanceContainsBlock');
        $method->setAccessible(true);

        return $method->invoke($controller, $instance, $bID);
    }

    private function makeInstance(array $slotBlockIDs, array $ruleBlockIDs): InstanceEntity
    {
        $slots = [];
        foreach ($slotBlockIDs as $id) {
            $slot = $this->createMock(InstanceSlot::class);
            $slot->method('getBlockID')->willReturn($id);
            $slots[] = $slot;
        }
        $rules = [];
        foreach ($ruleBlockIDs as $id) {
            $rule = $this->createMock(InstanceSlotRule::class);
            $rule->method('getBlockID')->willReturn($id);
            $rules[] = $rule;
        }
        $instance = $this->createMock(InstanceEntity::class);
        $instance->method('getSlots')->willReturn(new ArrayCollection($slots));
        $instance->method('getRules')->willReturn(new ArrayCollection($rules));

        return $instance;
    }

    public function testBlockInInstanceSlotsIsAccepted()
    {
        $instance = $this->makeInstance([10, 11], []);
        $this->assertTrue($this->callContains($instance, '11'));
        $this->assertTrue($this->callContains($instance, 10));
    }

    public function testBlockInInstanceRulesIsAccepted()
    {
        $instance = $this->makeInstance([10], [42]);
        $this->assertTrue($this->callContains($instance, '42'));
    }

    public function testForeignBlockIsRejected()
    {
        $instance = $this->makeInstance([10, 11], [42]);
        $this->assertFalse($this->callContains($instance, '152'));
    }

    public function testInvalidBlockIDsAreRejected()
    {
        $instance = $this->makeInstance([10], [42]);
        $this->assertFalse($this->callContains($instance, null));
        $this->assertFalse($this->callContains($instance, ''));
        $this->assertFalse($this->callContains($instance, '0'));
        $this->assertFalse($this->callContains($instance, '10abc'));
        $this->assertFalse($this->callContains($instance, ['10']));
    }

    public function testEmptyInstanceRejectsEverything()
    {
        $instance = $this->makeInstance([], []);
        $this->assertFalse($this->callContains($instance, '1'));
    }
}