<?php

namespace App\Services\Implementation;

use App\DTO\Service\ResetPasswordServiceDTO;
use App\Enums\RulesToValidators\CustomRules;
use App\Services\Contracts\PasswordResetServiceInterface;
use App\Validators\PasswordResetValidator;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetService implements PasswordResetServiceInterface
{
    private PasswordResetValidator $validator;
    public function __construct(PasswordResetValidator $validator)
    {
        $this->validator = $validator;
    }

    public function resetPassword(ResetPasswordServiceDTO $dto): void
    {
        $this->validator->validate(CustomRules::RESET_PASSWORD, $dto);

        $status = Password::reset($dto->toArray(), function ($user, $password) {
            $user->forceFill(['password' => $password])->save();
        });

        if ($status !== Password::PASSWORD_RESET){
            throw ValidationException::withMessages([
                'token' => 'Invalid or expired token.',
            ]);
        }
    }

    public function sendResetPassword(ResetPasswordServiceDTO $dto): void
    {
        $this->validator->validate(CustomRules::SEND_RESET_PASSWORD, $dto);
        Password::sendResetLink($dto->toArray());
    }
}
