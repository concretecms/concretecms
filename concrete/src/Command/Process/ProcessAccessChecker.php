<?php

namespace Concrete\Core\Command\Process;

use Concrete\Core\Entity\Command\Process;
use Concrete\Core\Page\Page;
use Concrete\Core\Permission\Checker;
use Concrete\Core\User\User;

/**
 * Decides who may see background process activity.
 *
 * CSRF tokens only prove a request came from this site; they are not authorization.
 * - Guests may never see process activity.
 * - Users who can view the dashboard activity page may see every process.
 * - Other registered users may only see processes they started themselves.
 */
class ProcessAccessChecker
{
    public const ACTIVITY_PAGE_PATH = '/dashboard/system/automation/activity';

    /**
     * Can the given (current) user manage/see all process activity?
     */
    public function canManageActivity(User $user): bool
    {
        if (!$user->isRegistered()) {
            return false;
        }
        $page = Page::getByPath(self::ACTIVITY_PAGE_PATH);
        if (!$page || $page->isError()) {
            return false;
        }
        $checker = new Checker($page);

        return (bool) $checker->canViewPage();
    }

    public function canViewProcess(Process $process, User $user, bool $canManageActivity): bool
    {
        if (!$user->isRegistered()) {
            return false;
        }
        if ($canManageActivity) {
            return true;
        }
        $currentUserID = (int) $user->getUserID();
        if ($currentUserID <= 0) {
            return false;
        }
        $owner = $process->getUser();
        if (!is_object($owner) || !method_exists($owner, 'getUserID')) {
            return false;
        }

        return (int) $owner->getUserID() === $currentUserID;
    }

    /**
     * @param iterable|Process[] $processes
     *
     * @return Process[]
     */
    public function filterVisible($processes, User $user, bool $canManageActivity): array
    {
        $result = [];
        foreach ($processes as $process) {
            if ($process instanceof Process && $this->canViewProcess($process, $user, $canManageActivity)) {
                $result[] = $process;
            }
        }

        return $result;
    }
}