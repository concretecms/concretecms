<?php

namespace Concrete\Controller\Dialog\Process;

use Concrete\Controller\Backend\UserInterface as BackendInterfaceController;
use Concrete\Core\Command\Process\ProcessAccessChecker;
use Concrete\Core\Entity\Command\Process;
use Concrete\Core\Notification\Events\Traits\SubscribeToProcessTopicsTrait;
use Concrete\Core\User\User;
use Doctrine\ORM\EntityManager;

class Activity extends BackendInterfaceController
{

    use SubscribeToProcessTopicsTrait;

    protected $viewPath = '/dialogs/process/activity';

    protected function canAccess()
    {
        $user = $this->app->make(User::class);
        if (!$user->isRegistered()) {
            return false;
        }
        $token = $this->app->make('token');
        return $token->validate('view_activity', $this->request->attributes->get('viewToken'));
    }

    public function view()
    {
        $user = $this->app->make(User::class);
        $accessChecker = $this->app->make(ProcessAccessChecker::class);
        $showManageActivityButton = $accessChecker->canManageActivity($user);
        $processes = $this->app->make(EntityManager::class)->getRepository(Process::class)->findRunning();
        $processes = $accessChecker->filterVisible($processes, $user, $showManageActivityButton);
        $this->set('processes', $processes);
        $this->set('showManageActivityButton', $showManageActivityButton);
        $this->subscribeToProcessTopicsIfNotificationEnabled();
    }

}