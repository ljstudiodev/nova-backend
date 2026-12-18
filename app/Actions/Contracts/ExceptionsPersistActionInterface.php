<?php

namespace App\Actions\Contracts;

use App\DTO\Repository\ApiExceptionRepositoryDTO;

interface ExceptionsPersistActionInterface
{
    public function execute(ApiExceptionRepositoryDTO $dto): void;
}
