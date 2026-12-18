<?php

namespace Tests\Unit\Listener;

use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use App\Listeners\ActivityStoreListener;
use App\Models\Activity;
use App\Models\ExamAttempt;
use App\Models\UserProgress;
use App\Services\Contracts\ActivityServiceInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActivityStorageListenerTest extends TestCase
{
    #[Test]
    public function it_creates_activity_via_listener()
    {
        $data = [
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
            'ip_address' => '127.0.0.1',
        ];

        $activity = Activity::factory()->create($data);

        $service = \Mockery::mock(ActivityServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->andReturn($activity);

        $event = new ActivityStoreEvent($data);
        $listener = new ActivityStoreListener($service);

        $listener->handle($event);
    }
}
