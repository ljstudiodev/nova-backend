<?php

namespace App\Listeners;

use App\Events\ActivityStoreEvent;
use App\Services\Contracts\ActivityServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class ActivityStoreListener implements ShouldQueue
{
    use InteractsWithQueue;

    private ActivityServiceInterface $activityService;
    /**
     * Create the event listener.
     */
    public function __construct(ActivityServiceInterface $activityService)
    {
        $this->activityService = $activityService;
    }

    /**
     * Handle the event.
     */
    public function handle(ActivityStoreEvent $event): void
    {
        $this->activityService->create($event->dto);
    }
}
