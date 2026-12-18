<?php

namespace Concrete\Tests\Command\Process;

use Concrete\Core\Command\Process\ProcessAccessChecker;
use Concrete\Core\Entity\Command\Process;
use Concrete\Core\Entity\User\User as UserEntity;
use Concrete\Core\User\User;
use Concrete\Tests\TestCase;

class ProcessAccessCheckerTest extends TestCase
{
    private function makeUser(bool $registered, int $id)
    {
        $user = $this->getMockBuilder(User::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['isRegistered', 'getUserID'])
            ->getMock();
        $user->method('isRegistered')->willReturn($registered);
        $user->method('getUserID')->willReturn($id);

        return $user;
    }

    private function makeProcess(?int $ownerID)
    {
        $process = new Process();
        if ($ownerID !== null) {
            $owner = $this->getMockBuilder(UserEntity::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['getUserID'])
                ->getMock();
            $owner->method('getUserID')->willReturn($ownerID);
            $process->setUser($owner);
        }

        return $process;
    }

    public function testGuestCannotViewAnyProcessEvenWithManageFlag()
    {
        $checker = new ProcessAccessChecker();
        $guest = $this->makeUser(false, 0);
        $this->assertFalse($checker->canViewProcess($this->makeProcess(1), $guest, true));
        $this->assertFalse($checker->canViewProcess($this->makeProcess(null), $guest, false));
        $this->assertSame([], $checker->filterVisible([$this->makeProcess(1), $this->makeProcess(null)], $guest, true));
    }

    public function testGuestCannotManageActivity()
    {
        $checker = new ProcessAccessChecker();
        $this->assertFalse($checker->canManageActivity($this->makeUser(false, 0)));
    }

    public function testManagerSeesAllProcesses()
    {
        $checker = new ProcessAccessChecker();
        $admin = $this->makeUser(true, 1);
        $processes = [$this->makeProcess(1), $this->makeProcess(5), $this->makeProcess(null)];
        $this->assertCount(3, $checker->filterVisible($processes, $admin, true));
    }

    public function testRegularUserOnlySeesOwnProcesses()
    {
        $checker = new ProcessAccessChecker();
        $editor = $this->makeUser(true, 5);
        $own = $this->makeProcess(5);
        $other = $this->makeProcess(1);
        $orphan = $this->makeProcess(null);

        $this->assertTrue($checker->canViewProcess($own, $editor, false));
        $this->assertFalse($checker->canViewProcess($other, $editor, false));
        $this->assertFalse($checker->canViewProcess($orphan, $editor, false));
        $this->assertSame([$own], $checker->filterVisible([$other, $own, $orphan], $editor, false));
    }
}