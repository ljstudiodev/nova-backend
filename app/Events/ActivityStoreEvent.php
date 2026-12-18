<?php

namespace App\Events;

use App\DTO\Service\ActivityServiceDTO;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Jenssegers\Agent\Agent;

class ActivityStoreEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public ActivityServiceDTO $dto;
    /**
     * Create a new event instance.
     */
    public function __construct(array $activityData)
    {
        $agent = new Agent();
        $activityData['browser'] = $agent->browser();
        $activityData['os'] = $agent->platform();
        $activityData['is_robot'] = $agent->isRobot();
        $activityData['is_mobile'] = $agent->isMobile();
        $activityData['is_desktop'] = $agent->isDesktop();
        $activityData['is_tablet'] = $agent->isTablet();
        $activityData['device'] = $agent->device();
        $activityData['robot'] = $agent->robot();

        $this->dto = ActivityServiceDTO::fromArray($activityData);
    }
}
