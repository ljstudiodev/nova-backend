<?php

namespace App\Services\Implementation\User;

use App\Actions\Contracts\AchievementProgressActionInterface;
use App\DTO\Service\User\UserAchievementProgressServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Services\Contracts\User\UserAchievementServiceInterface;
use App\Validators\User\UserAchievementValidator;
use Illuminate\Support\Collection;

class UserAchievementService implements UserAchievementServiceInterface
{
    private AchievementProgressActionInterface $action;
    private UserAchievementValidator $validator;
    public function __construct(AchievementProgressActionInterface $action, UserAchievementValidator $validator){
        $this->action = $action;
        $this->validator = $validator;
    }

    public function progress(UserAchievementProgressServiceDTO $dtoService): Collection
    {
        $this->validator->validate(CrudRules::GET, $dtoService);
        return $this->action->execute($dtoService);
    }

}
