<?php

namespace App\Actions\Contracts;

use App\Events\UserAchievementMetricCheckEvent;

interface UserAchievementMetricCheckActionInterface
{
    public function execute(UserAchievementMetricCheckEvent $event): void;
}
