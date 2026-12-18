<?php

namespace App\Actions\Implementation;

use App\Actions\Contracts\AchievementCriteriaValueActionInterface;
use App\Enums\AchievementMetrics;
use App\Models\AchievementCriteria;
use App\Models\User;
use App\Repositories\Contracts\TrainingRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Support\Collection;

/**
 * Regra de contagem dos critérios, a mesma para a concessão e para o progresso.
 */
class AchievementCriteriaValueAction implements AchievementCriteriaValueActionInterface
{
    private UserRepositoryInterface $userRepository;
    private TrainingRepositoryInterface $trainingRepository;

    public function __construct(
        UserRepositoryInterface $userRepository,
        TrainingRepositoryInterface $trainingRepository
    ){
        $this->userRepository = $userRepository;
        $this->trainingRepository = $trainingRepository;
    }

    public function currentValues(User $user, Collection $criteria): array
    {
        $values = [];
        $totals = [];
        $records = [];

        foreach ($criteria as $criterion) {
            $metric = $criterion->metric->value;

            // Critério por item filtra os registros em memória (uma consulta por métrica,
            // não uma por item); o total continua sendo um count.
            $values[$criterion->id] = match (true) {
                $criterion->metric === AchievementMetrics::EXAM_MIN_SCORE =>
                    $totals["$metric:$criterion->target_value"] ??= $this->userRepository
                        ->countUserExamAttemptsPassedWithMinScore($user, $criterion->target_value),
                $criterion->itemId() !== null => $criterion->matchingRecords(
                    $records[$metric] ??= $this->completedRecords($criterion->metric, $user)
                )->count(),
                default => $totals[$metric] ??= $this->total($criterion->metric, $user),
            };
        }

        return $values;
    }

    public function isMet(AchievementCriteria $criterion, int $currentValue): bool
    {
        // Em exams_min_score a meta é a nota (já filtrada na contagem): basta uma tentativa.
        $needed = $criterion->metric === AchievementMetrics::EXAM_MIN_SCORE ? 1 : $criterion->target_value;

        return $currentValue >= $needed;
    }

    private function total(AchievementMetrics $metric, User $user): int
    {
        return match ($metric) {
            AchievementMetrics::COURSES_COMPLETED   => $this->userRepository->countUserCoursesCompleted($user),
            AchievementMetrics::TRAILS_COMPLETED    => $this->userRepository->countUserTrailsCompleted($user),
            AchievementMetrics::TRAININGS_COMPLETED => $this->trainingRepository->countUserTrainingsCompleted($user),
            AchievementMetrics::EXAMS_PASSED        => $this->userRepository->countUserExamAttemptsPassed($user),
            AchievementMetrics::VIDEO_ACTIVE_DAYS   => $this->userRepository->countUserProgressDaily($user),
        };
    }

    /** Só para as métricas que aceitam item. */
    private function completedRecords(AchievementMetrics $metric, User $user): Collection
    {
        return match ($metric) {
            AchievementMetrics::COURSES_COMPLETED   => $this->userRepository->getUserCoursesCompleted($user),
            AchievementMetrics::TRAILS_COMPLETED    => $this->userRepository->getUserTrailsCompleted($user),
            AchievementMetrics::TRAININGS_COMPLETED => $this->trainingRepository->getUserTrainingsCompleted($user),
            AchievementMetrics::EXAMS_PASSED        => $this->userRepository->getUserExamAttemptPassed($user),
        };
    }
}
