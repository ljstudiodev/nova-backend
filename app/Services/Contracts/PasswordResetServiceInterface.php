<?php

namespace App\Services\Contracts;

use App\DTO\Service\ResetPasswordServiceDTO;

interface PasswordResetServiceInterface
{
    public function sendResetPassword(ResetPasswordServiceDTO $dto): void;
    public function resetPassword(ResetPasswordServiceDTO $dto): void;
}
