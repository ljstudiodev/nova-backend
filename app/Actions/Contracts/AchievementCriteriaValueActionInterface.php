<?php

namespace App\Actions\Contracts;

use App\Models\AchievementCriteria;
use App\Models\User;
use Illuminate\Support\Collection;

interface AchievementCriteriaValueActionInterface
{
    /**
     * Valor atual do usuário em cada critério.
     *
     * @param Collection<int, AchievementCriteria> $criteria
     * @return array<int, int> id do critério => valor
     */
    public function currentValues(User $user, Collection $criteria): array;

    public function isMet(AchievementCriteria $criterion, int $currentValue): bool;
}
