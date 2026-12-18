<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserCourseCompletedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $course_id;
    public int $userId;
    /**
     * Create a new event instance.
     */
    public function __construct(array $data)
    {
        $this->course_id = $data['course_id'];
        $this->userId = $data["user_id"];
    }
}
