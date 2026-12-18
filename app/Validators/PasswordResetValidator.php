<?php

namespace App\Validators;

use App\DTO\Service\ResetPasswordServiceDTO;
use App\Enums\RulesToValidators\CustomRules;
use Illuminate\Support\Facades\Validator;

class PasswordResetValidator
{
   private array $rules;
    public function __construct()
    {
        $this->rules[CustomRules::RESET_PASSWORD->value] = [
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
            'password_confirmation' => 'required|min:8'
        ];

        $this->rules[CustomRules::SEND_RESET_PASSWORD->value] = [
            'token' => 'prohibited',
            'email' => 'required|email',
            'password' => 'prohibited',
            'password_confirmation' => 'prohibited'
        ];
    }

    public function validate(CustomRules $method, ResetPasswordServiceDTO $dto): void{
        Validator::make($dto->toArray(), $this->rules[$method->value])->validate();
    }
}
