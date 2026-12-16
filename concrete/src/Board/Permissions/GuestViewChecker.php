<?php

namespace Concrete\Core\Board\Permissions;

use Concrete\Core\Entity\Calendar\Calendar;
use Concrete\Core\Page\Page;
use Concrete\Core\Permission\Access\Entity\GroupEntity;
use Concrete\Core\Permission\Key\Key;
use Concrete\Core\User\Group\Group;

defined('C5_EXECUTE') or die('Access Denied.');

/**
 * Checks whether the Guest group may view an object.
 *
 * Boards are usually generated from the CLI or a queue, without a session, so the permissions of the
 * current user can't be used.
 */
class GuestViewChecker
{
    /**
     * @var \Concrete\Core\Permission\Access\Entity\Entity|null
     */
    protected $guestAccessEntity;

    public function canGuestViewPage(Page $page): bool
    {
        if ($page->isError()) {
            return false;
        }

        return $this->canGuestAccess('view_page', $page);
    }

    public function canGuestViewCalendar(Calendar $calendar): bool
    {
        return $this->canGuestAccess('view_calendar', $calendar);
    }

    /**
     * @param string $permissionKeyHandle
     * @param object $object
     */
    protected function canGuestAccess(string $permissionKeyHandle, $object): bool
    {
        $key = Key::getByHandle($permissionKeyHandle);
        if (!$key) {
            return false;
        }
        $key->setPermissionObject($object);
        $access = $key->getPermissionAccessObject();
        if (!is_object($access)) {
            return false;
        }

        return (bool) $access->validateAccessEntities([$this->getGuestAccessEntity()]);
    }

    protected function getGuestAccessEntity()
    {
        if ($this->guestAccessEntity === null) {
            $this->guestAccessEntity = GroupEntity::getOrCreate(Group::getByID(GUEST_GROUP_ID));
        }

        return $this->guestAccessEntity;
    }
}
