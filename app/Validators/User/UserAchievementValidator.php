<?php

namespace App\Validators\User;

use App\DTO\Service\User\UserAchievementProgressServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;

class UserAchievementValidator
{
    private array $rules;
    public function __construct()
    {
        $this->rules[CrudRules::GET->value] = [
            'user_id' => 'required|integer|exists:users,id',
        ];
    }

    public function validate(CrudRules $method, UserAchievementProgressServiceDTO $dto){
        Validator::make($dto->toArray(), $this->rules[$method->value])->validated();
    }
}
