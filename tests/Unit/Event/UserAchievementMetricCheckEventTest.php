<?php

namespace Event;

use App\Enums\AchievementMetrics;
use App\Events\UserAchievementMetricCheckEvent;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAchievementMetricCheckEventTest extends TestCase
{
    #[Test]
    public function it_sets_all_fields_from_the_given_data()
    {
        $event = new UserAchievementMetricCheckEvent([
            'user_id' => 1,
            'metric' => AchievementMetrics::COURSES_COMPLETED,
            'training_id' => 3,
        ]);

        $this->assertEquals(1, $event->user_id);
        $this->assertEquals(AchievementMetrics::COURSES_COMPLETED, $event->metric);
        $this->assertEquals(3, $event->training_id);
    }

    #[Test]
    public function it_defaults_training_id_to_null_when_omitted()
    {
        $event = new UserAchievementMetricCheckEvent([
            'user_id' => 1,
            'metric' => AchievementMetrics::EXAMS_PASSED,
        ]);

        $this->assertNull($event->training_id);
    }
}
