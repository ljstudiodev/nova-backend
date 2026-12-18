<?php

namespace App\Actions\Implementation;

use App\Actions\Contracts\AchievementCriteriaValueActionInterface;
use App\Actions\Contracts\AchievementProgressActionInterface;
use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Response\User\UserAchievementProgressResponseDTO;
use App\DTO\Service\User\UserAchievementProgressServiceDTO;
use App\Enums\AchievementLevels;
use App\Enums\AchievementMetrics;
use App\Repositories\Contracts\Achievement\AchievementRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Support\Collection;

class AchievementProgressAction implements AchievementProgressActionInterface
{
    private UserRepositoryInterface $userRepository;
    private AchievementRepositoryInterface $achievementRepository;
    private AchievementCriteriaValueActionInterface $criteriaValueAction;
    public function __construct(
        UserRepositoryInterface $userRepository,
        AchievementRepositoryInterface $achievementRepository,
        AchievementCriteriaValueActionInterface $criteriaValueAction
    ){
        $this->userRepository = $userRepository;
        $this->achievementRepository = $achievementRepository;
        $this->criteriaValueAction = $criteriaValueAction;
    }

    public function execute(UserAchievementProgressServiceDTO $dtoService): Collection{
        $user = $this->userRepository->simpleGetUserById($dtoService->user_id);
        $achievements = $this->achievementRepository->getAchievements(AchievementRepositoryDTO::fromArray([
            'is_active' => true,
            'perPage' => 'all'
        ]))->groupBy('family_key');

        $order = array_flip(AchievementLevels::toArray());
        $earnedIds = $user->achievements()->pluck('achievements.id')->flip();

        $nextByFamily = $achievements
            ->map(fn ($group) => $group
                ->sortBy(fn ($a) => $order[$a->level->value])
                ->first(fn ($a) => !isset($earnedIds[$a->id])))
            ->filter();

        // exams_min_score é exibido sem current/percent, então não precisa ser contado.
        $values = $this->criteriaValueAction->currentValues($user, $nextByFamily
            ->flatMap(fn ($achievement) => $achievement->criteria)
            ->reject(fn ($criterion) => $criterion->metric === AchievementMetrics::EXAM_MIN_SCORE));

        $result = collect();

        foreach ($nextByFamily as $familyKey => $next) {
            $rules = [];
            foreach ($next->criteria as $criterion) {
                $current = $values[$criterion->id] ?? null;

                $rules[] = [
                    'metric' => $criterion->metric->value,
                    'current' => $current,
                    'target' => $criterion->target_value,
                    'percent' => match (true) {
                        $current === null => null,
                        $criterion->target_value <= 0  => 100,
                        default => min(100, intdiv($current * 100, $criterion->target_value)),
                    },
                ];
            }

            $dto = UserAchievementProgressResponseDTO::fromArray([
                'id' => $next->id,
                'family_key' => $familyKey,
                'name' => $next->name,
                'level' => $next->level->value,
                'icon_key' => $next->icon_key->value,
                'background_color' => $next->background_color->value,
                'rules' => $rules,
            ]);

            $result->add($dto);
        }

        return $result;
    }
}
