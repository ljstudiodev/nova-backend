<?php

namespace App\Listeners;

use App\Actions\Contracts\SubscriptionManagementActionInterface;
use App\Events\SubscriptionUserUpdateEvent;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;

class SubscriptionUserUpdateListener implements ShouldQueue, ShouldHandleEventsAfterCommit
{
    private SubscriptionManagementActionInterface $action;
    public function __construct(SubscriptionManagementActionInterface $action)
    {
        $this->action = $action;
    }

    /**
     * Handle the event.
     */
    public function handle(SubscriptionUserUpdateEvent $event): void
    {
        $this->action->userUpdate($event->user);
    }
}
