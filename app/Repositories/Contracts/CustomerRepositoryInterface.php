<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\CustomerRepositoryDTO;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CustomerRepositoryInterface
{
    public function create(CustomerRepositoryDTO $dto): Customer;
    public function getCustomers(CustomerRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getCustomerById(int $id): Customer;
    public function update(CustomerRepositoryDTO $dto, Customer $customer): Customer;
    public function delete(Customer $customer): void;
    public function getCustomerByIdWithTrashed(int $id): Customer;
    public function restore(Customer $record): Customer;
}
