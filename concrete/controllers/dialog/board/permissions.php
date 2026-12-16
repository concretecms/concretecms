<?php
namespace Concrete\Controller\Dialog\Board;

use Concrete\Core\Entity\Board\Board;
use Concrete\Core\Error\UserMessageException;
use Concrete\Core\Permission\Checker;
use Concrete\Core\View\DialogView;
use Doctrine\ORM\EntityManagerInterface;

defined('C5_EXECUTE') or die('Access Denied.');

class Permissions extends \Concrete\Core\Controller\Controller
{
    /**
     * The permission category handles that this dialog is allowed to render.
     *
     * @var string[]
     */
    protected $allowedCategoryHandles = ['board', 'board_admin'];

    public function view($pkCategoryHandle)
    {
        $pkCategoryHandle = (string) $pkCategoryHandle;
        if (!in_array($pkCategoryHandle, $this->allowedCategoryHandles, true)) {
            throw new UserMessageException(t('Access Denied'));
        }

        if ($pkCategoryHandle === 'board' && !$this->request->query->get('boardID')) {
            throw new UserMessageException(t('Access Denied'));
        }

        $checker = new Checker();
        if (!$checker->canAccessTaskPermissions()) {
            throw new UserMessageException(t('Access Denied'));
        }

        if ($this->request->query->has('boardID')) {
            $board = $this->app->make(EntityManagerInterface::class)->find(Board::class, $this->request->query->get('boardID'));
            if ($board === null) {
                throw new UserMessageException(t('Failed to find the board requested.'));
            }
            $this->set('board', $board);
        }

        $v = new DialogView('/dialogs/permissions/' . $pkCategoryHandle);
        $v->setController($this);

        return $v;
    }
}