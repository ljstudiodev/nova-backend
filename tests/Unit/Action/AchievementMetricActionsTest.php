<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\AchievementMetrics\AchievementCourseCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementExamsPassedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementExamsPassedMinScoreAction;
use App\Actions\Implementation\AchievementMetrics\AchievementTrailsCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementTrainingsCompletedAction;
use App\Actions\Implementation\AchievementMetrics\AchievementVideoActiveDaysAction;
use App\DTO\Service\User\UserAchievementServiceDTO;
use App\Enums\AchievementMetrics;
use App\Events\UserAchievementMetricCheckEvent;
use App\Services\Contracts\Achievement\AchievementCriteriaServiceInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementMetricActionsTest extends TestCase
{
    public static function actions(): array
    {
        return [
            'cursos' => [AchievementCourseCompletedAction::class, AchievementMetrics::COURSES_COMPLETED],
            'trilhas' => [AchievementTrailsCompletedAction::class, AchievementMetrics::TRAILS_COMPLETED],
            'treinamentos' => [AchievementTrainingsCompletedAction::class, AchievementMetrics::TRAININGS_COMPLETED],
            'provas' => [AchievementExamsPassedAction::class, AchievementMetrics::EXAMS_PASSED],
            'nota minima' => [AchievementExamsPassedMinScoreAction::class, AchievementMetrics::EXAM_MIN_SCORE],
            'dias ativos' => [AchievementVideoActiveDaysAction::class, AchievementMetrics::VIDEO_ACTIVE_DAYS],
        ];
    }

    #[Test]
    #[DataProvider('actions')]
    public function it_forwards_the_user_and_the_metric_to_the_service(string $actionClass, AchievementMetrics $metric)
    {
        $event = new UserAchievementMetricCheckEvent(['user_id' => 7, 'metric' => $metric]);

        $service = Mockery::mock(AchievementCriteriaServiceInterface::class);
        $service->shouldReceive('addUserAchievement')
            ->once()
            ->with(Mockery::on(fn (UserAchievementServiceDTO $dto) => $dto->user_id === 7 && $dto->metric === $metric));

        (new $actionClass($service))->execute($event);
    }
}
