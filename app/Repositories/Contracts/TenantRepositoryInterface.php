<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\TenantRepositoryDTO;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TenantRepositoryInterface
{
    public function create(TenantRepositoryDTO $dto): Tenant;
    public function getTenants(TenantRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getTenantById(int $id): Tenant;
    public function getDefaultTenant(): ?Tenant;
    public function changeDefaultTenant(Tenant $tenant): Tenant;
    public function getTenantByUserId(TenantRepositoryDTO $dto): ?Tenant;
    public function update(TenantRepositoryDTO $dto, Tenant $tenant): Tenant;
    public function delete(Tenant $tenant): void;
    public function getTenantByIdWithTrashed(int $id): Tenant;
    public function restore(Tenant $record): Tenant;
}
