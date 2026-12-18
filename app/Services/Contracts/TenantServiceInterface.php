<?php

namespace App\Services\Contracts;

use App\DTO\Service\TenantServiceDTO;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TenantServiceInterface
{
    public function list(TenantServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function create(TenantServiceDTO $dtoService): Tenant;
    public function show(int $id): Tenant;
    public function getDefault(): ?Tenant;
    public function changeDefaultTenant(int $id): Tenant;
    public function getTenantByUserId(int $userId): Tenant;
    public function update(TenantServiceDTO $dtoService, Int $id): Tenant;
    public function delete(int $id): void;
    public function restore(int $id): Tenant;
}
