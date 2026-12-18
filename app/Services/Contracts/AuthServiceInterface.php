<?php

namespace App\Services\Contracts;


use App\DTO\Response\AuthResponseDTO;
use App\DTO\Service\User\UserServiceDTO;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

interface AuthServiceInterface
{
    public function register(UserServiceDTO $dtoService): User;
    public function login(UserServiceDTO $dtoService): ?AuthResponseDTO;
    public function logout(): Authenticatable;
    public function refresh(): ?AuthResponseDTO;
    public function verify(int $id, string $hash): void;
    public function resendVerification(UserServiceDTO $dto): void;
}
