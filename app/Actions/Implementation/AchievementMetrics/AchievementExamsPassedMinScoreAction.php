<?php

namespace App\Actions\Implementation\AchievementMetrics;

use App\Actions\Contracts\UserAchievementMetricCheckActionInterface;
use App\DTO\Service\User\UserAchievementServiceDTO;
use App\Events\UserAchievementMetricCheckEvent;
use App\Services\Contracts\Achievement\AchievementCriteriaServiceInterface;

class AchievementExamsPassedMinScoreAction implements UserAchievementMetricCheckActionInterface
{
    private AchievementCriteriaServiceInterface $service;

    public function __construct(AchievementCriteriaServiceInterface $achievementService){
        $this->service = $achievementService;
    }

    /** O valor de cada critério é calculado pelo serviço; o evento só diz qual métrica mudou. */
    public function execute(UserAchievementMetricCheckEvent $event): void{
        $this->service->addUserAchievement(UserAchievementServiceDTO::fromArray([
            'user_id' => $event->user_id,
            'metric' => $event->metric,
        ]));
    }
}
