<?php

namespace App\Listeners;

use App\Actions\Contracts\SubscriptionManagementActionInterface;
use App\Events\SubscriptionUserCreateEvent;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;

class SubscriptionUserCreateListener implements ShouldQueue, ShouldHandleEventsAfterCommit
{
    private SubscriptionManagementActionInterface $action;
    public function __construct(SubscriptionManagementActionInterface $action)
    {
        $this->action = $action;
    }

    /**
     * Handle the event.
     */
    public function handle(SubscriptionUserCreateEvent $event): void
    {
        $this->action->userCreate($event->user);
    }
}
