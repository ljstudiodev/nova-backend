<?php

namespace App\Services\Contracts;

use App\DTO\Service\ApiExceptionServiceDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ApiExceptionServiceInterface
{
    public function list(ApiExceptionServiceDTO $dtoService): LengthAwarePaginator|Collection;
}
