<?php

namespace Event;

use App\DTO\Service\ActivityServiceDTO;
use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Models\UserProgress;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActivityStorageEventTest extends TestCase
{
    #[Test]
    public function it_creates_activity_storage_event(){
        $event = new ActivityStoreEvent([
            'user_id' => User::factory()->create()->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertInstanceOf(ActivityServiceDTO::class, $event->dto);
    }

    #[Test]
    public function it_populates_agent_fields_in_dto()
    {
        $event = new ActivityStoreEvent([
            'user_id' => User::factory()->create()->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertObjectHasProperty('browser', $event->dto);
        $this->assertObjectHasProperty('os', $event->dto);
        $this->assertObjectHasProperty('is_robot', $event->dto);
        $this->assertObjectHasProperty('is_mobile', $event->dto);
        $this->assertObjectHasProperty('is_desktop', $event->dto);
        $this->assertObjectHasProperty('is_tablet', $event->dto);
        $this->assertObjectHasProperty('device', $event->dto);
        $this->assertObjectHasProperty('robot', $event->dto);
    }

    #[Test]
    public function it_populates_agent_fields_from_user_agent_header()
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

        $event = new ActivityStoreEvent([
            'user_id' => User::factory()->create()->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
            'ip_address' => '127.0.0.1',
        ]);

        unset($_SERVER['HTTP_USER_AGENT']);

        $this->assertNotEmpty($event->dto->browser);
        $this->assertNotEmpty($event->dto->os);
        $this->assertNotNull($event->dto->is_desktop);
        $this->assertNotNull($event->dto->is_mobile);
        $this->assertNotNull($event->dto->is_tablet);
        $this->assertNotNull($event->dto->is_robot);
    }

    #[Test]
    public function it_preserves_original_activity_data_alongside_agent_fields()
    {
        $user = User::factory()->create();
        $examAttempt = ExamAttempt::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $event = new ActivityStoreEvent([
            'user_id' => $user->id,
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => $examAttempt->id,
            'user_progress_id' => $userProgress->id,
            'ip_address' => '10.0.0.1',
        ]);

        $this->assertEquals($user->id, $event->dto->user_id);
        $this->assertEquals(ActivityTypes::CREATE->value, $event->dto->activity_type);
        $this->assertEquals($examAttempt->id, $event->dto->exam_attempt_id);
        $this->assertEquals($userProgress->id, $event->dto->user_progress_id);
        $this->assertEquals('10.0.0.1', $event->dto->ip_address);
    }

    #[Test]
    public function it_carries_payment_id_into_the_dto()
    {
        $event = new ActivityStoreEvent([
            'activity_type' => ActivityTypes::CREATE->value,
            'payment_id' => 15,
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertSame(15, $event->dto->payment_id);
        $this->assertNull($event->dto->exam_attempt_id);
        $this->assertNull($event->dto->user_progress_id);
    }

    #[Test]
    public function it_carries_each_activity_type_into_the_dto()
    {
        foreach (ActivityTypes::cases() as $type) {
            $event = new ActivityStoreEvent([
                'activity_type' => $type->value,
                'payment_id' => 1,
            ]);

            $this->assertSame($type->value, $event->dto->activity_type);
        }
    }
}
