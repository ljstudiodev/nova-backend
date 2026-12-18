<?php

namespace App\Listeners;

use App\Actions\Implementation\AchievementMetrics\AchievementCourseCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementExamsPassedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementExamsPassedMinScoreAction;
use App\Actions\Implementation\AchievementMetrics\AchievementTrailsCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementTrainingsCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementVideoActiveDaysAction;
use App\Enums\AchievementMetrics;
use App\Events\UserAchievementMetricCheckEvent;
use Illuminate\Contracts\Queue\ShouldQueue;

class UserAchievementMetricCheckListener implements ShouldQueue
{

    /**
     * Handle the event.
     */
    public function handle(UserAchievementMetricCheckEvent $event): void
    {
        $action = match ($event->metric) {
            AchievementMetrics::COURSES_COMPLETED => app(AchievementCourseCompletedAction::class),
            AchievementMetrics::TRAILS_COMPLETED => app(AchievementTrailsCompletedAction::class),
            AchievementMetrics::TRAININGS_COMPLETED => app(AchievementTrainingsCompletedAction::class),
            AchievementMetrics::EXAMS_PASSED => app(AchievementExamsPassedAction::class),
            AchievementMetrics::EXAM_MIN_SCORE => app(AchievementExamsPassedMinScoreAction::class),
            AchievementMetrics::VIDEO_ACTIVE_DAYS => app(AchievementVideoActiveDaysAction::class),
        };

        $action->execute($event);
    }
}
