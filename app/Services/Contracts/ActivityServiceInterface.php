<?php

namespace App\Services\Contracts;

use App\DTO\Service\ActivityServiceDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ActivityServiceInterface
{
    public function list(ActivityServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function create(ActivityServiceDTO $dtoService): void;
}
