<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserTrailCompletedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $user;
    public array $courses;
    /**
     * Create a new event instance.
     */
    public function __construct(array $data)
    {
        $this->user = $data['user'];
        $this->courses = $data['courses'];

    }
}
