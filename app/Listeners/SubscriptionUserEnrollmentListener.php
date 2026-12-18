<?php

namespace App\Listeners;

use App\Actions\Contracts\SubscriptionManagementActionInterface;
use App\Events\SubscriptionUserEnrollmentEvent;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;

class SubscriptionUserEnrollmentListener implements ShouldQueue, ShouldHandleEventsAfterCommit
{
    private SubscriptionManagementActionInterface $action;
    public function __construct(SubscriptionManagementActionInterface $action)
    {
        $this->action = $action;
    }

    /**
     * Handle the event.
     */
    public function handle(SubscriptionUserEnrollmentEvent $event): void
    {
        $this->action->userEnrollment($event->user);
    }
}
