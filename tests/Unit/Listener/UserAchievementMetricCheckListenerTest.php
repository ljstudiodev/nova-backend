<?php

namespace Tests\Unit\Listener;

use App\Actions\Implementation\AchievementMetrics\AchievementCourseCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementExamsPassedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementTrailsCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementTrainingsCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementVideoActiveDaysAction;
use App\Enums\AchievementMetrics;
use App\Events\UserAchievementMetricCheckEvent;
use App\Listeners\UserAchievementMetricCheckListener;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAchievementMetricCheckListenerTest extends TestCase
{
    public static function metricToActionClass(): array
    {
        return [
            'courses_completed' => [AchievementMetrics::COURSES_COMPLETED, AchievementCourseCompletedAction::class],
            'trails_completed' => [AchievementMetrics::TRAILS_COMPLETED, AchievementTrailsCompletedAction::class],
            'trainings_completed' => [AchievementMetrics::TRAININGS_COMPLETED, AchievementTrainingsCompletedAction::class],
            'exams_passed' => [AchievementMetrics::EXAMS_PASSED, AchievementExamsPassedAction::class],
            'video_active_days' => [AchievementMetrics::VIDEO_ACTIVE_DAYS, AchievementVideoActiveDaysAction::class],
        ];
    }

    #[Test]
    #[DataProvider('metricToActionClass')]
    public function it_dispatches_to_the_action_matching_the_metric(AchievementMetrics $metric, string $actionClass)
    {
        $event = new UserAchievementMetricCheckEvent([
            'user_id' => 1,
            'metric' => $metric,
        ]);

        $action = Mockery::mock($actionClass);
        $action->shouldReceive('execute')
            ->once()
            ->with($event);
        $this->app->instance($actionClass, $action);

        (new UserAchievementMetricCheckListener())->handle($event);
    }
}
