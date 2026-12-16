<?php
namespace Concrete\Controller\Dialog\Calendar;

use Concrete\Core\Calendar\Calendar;
use Concrete\Core\Error\UserMessageException;
use Concrete\Core\Permission\Checker;
use Concrete\Core\View\DialogView;

defined('C5_EXECUTE') or die('Access Denied.');

class Permissions extends \Concrete\Core\Controller\Controller
{
    /**
     * The permission category handles that this dialog is allowed to render.
     *
     * @var string[]
     */
    protected $allowedCategoryHandles = ['calendar', 'calendar_admin'];

    public function view($pkCategoryHandle)
    {
        $pkCategoryHandle = (string) $pkCategoryHandle;
        if (!in_array($pkCategoryHandle, $this->allowedCategoryHandles, true)) {
            throw new UserMessageException(t('Access Denied'));
        }

        if ($pkCategoryHandle === 'calendar') {
            $caID = $this->request->query->get('caID');
            if (!$caID) {
                throw new UserMessageException(t('Access Denied'));
            }
            $calendar = Calendar::getByID($caID);
            if (!$calendar) {
                throw new UserMessageException(t('Access Denied'));
            }
            $checker = new Checker($calendar);
            if (!$checker->canEditCalendarPermissions()) {
                throw new UserMessageException(t('Access Denied'));
            }
            $this->set('calendar', $calendar);
        } else {
            $checker = new Checker();
            if (!$checker->canAccessTaskPermissions()) {
                throw new UserMessageException(t('Access Denied'));
            }
            if ($this->request->query->has('caID')) {
                $calendar = Calendar::getByID($this->request->query->get('caID'));
                $this->set('calendar', $calendar);
            }
        }

        $v = new DialogView('/dialogs/permissions/' . $pkCategoryHandle);
        $v->setController($this);

        return $v;
    }
}