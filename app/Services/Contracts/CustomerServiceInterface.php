<?php

namespace App\Services\Contracts;

use App\DTO\Service\CustomerServiceDTO;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CustomerServiceInterface
{
    public function list(CustomerServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): Customer;
    public function create(CustomerServiceDTO $dtoService): Customer;
    public function update(CustomerServiceDTO $dtoService, int $id): Customer;
    public function delete(int $id): void;
    public function restore(int $id): Customer;
}
