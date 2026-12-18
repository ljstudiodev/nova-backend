<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserCertificateCreateEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $user_id;
    public array $course_ids;
    public function __construct(array $data)
    {
        $this->user_id = $data['user_id'];
        $this->course_ids = $data['course_ids'];
    }
}
