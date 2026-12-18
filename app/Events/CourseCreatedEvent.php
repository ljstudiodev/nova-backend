<?php

namespace App\Events;

use App\Models\Course;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CourseCreatedEvent
{
    use Dispatchable, SerializesModels;

    public Course $course;
    public function __construct(Course $course)
    {
        $this->course = $course;
    }
}
