<?php

namespace App\Listeners;

use App\Actions\Contracts\CreateCertificateActionInterface;
use App\Events\UserCertificateCreateEvent;
use Illuminate\Contracts\Queue\ShouldQueue;

class UserCertificateCreateListener implements ShouldQueue
{
    private CreateCertificateActionInterface $action;
    public function __construct(CreateCertificateActionInterface $action){
        $this->action = $action;
    }
    /**
     * Handle the event.
     */
    public function handle(UserCertificateCreateEvent $event): void
    {
        $this->action->execute($event->course_ids, $event->user_id);
    }
}
