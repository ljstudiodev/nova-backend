<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\ApiExceptionRepositoryDTO;
use App\Models\ApiException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ApiExceptionRepositoryInterface
{
    public function createApiException (ApiExceptionRepositoryDTO $dto): ApiException;
    public function list(ApiExceptionRepositoryDTO $dto): LengthAwarePaginator|Collection;
}
