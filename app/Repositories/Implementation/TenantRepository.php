<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\TenantRepositoryDTO;
use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TenantRepository implements TenantRepositoryInterface
{
    private Tenant $tenantModel;

    public function __construct(Tenant $tenantModel)
    {
        $this->tenantModel = $tenantModel;
    }

    public function create(TenantRepositoryDTO $dto): Tenant
    {
        return $this->tenantModel->create($dto->toArray());
    }

    public function getTenants(TenantRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->tenantModel
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'LIKE', "%$dto->name%");
            })
            ->when($dto->domain, function ($query) use ($dto) {
                $query->where('domain', 'LIKE', "%$dto->domain%");
            })
            ->when($dto->dominant_color, function ($query) use ($dto) {
                $query->where('dominant_color', $dto->dominant_color);
            })
            ->when($dto->secondary_color, function ($query) use ($dto) {
                $query->where('secondary_color', $dto->secondary_color);
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getTenantById(int $id): Tenant
    {
        return $this->tenantModel->findOrFail($id);
    }

    public function getDefaultTenant(): ?Tenant
    {
        return $this->tenantModel->getDefaultTenant();
    }

    public function getTenantByUserId(TenantRepositoryDTO $dto): ?Tenant
    {
        return $this->tenantModel->whereHas('users', function ($query) use ($dto) {
            $query->where('users.id', $dto->user_id);
        })->first();
    }

    public function update(TenantRepositoryDTO $dto, Tenant $tenant): Tenant
    {
        $fillableFields = ['name', 'domain', 'dominant_color', 'secondary_color'];

        $data = $dto->toUpdateArray();

        foreach ($fillableFields as $field) {
            if (array_key_exists($field, $data)) {
                $tenant->{$field} = $data[$field];
            }
        }

        $tenant->save();
        return $tenant;
    }

    public function delete(Tenant $tenant): void
    {
        $tenant->delete();
    }

    public function changeDefaultTenant(Tenant $tenant): Tenant
    {
        $oldDefaultTenant = $this->getDefaultTenant();
        $oldDefaultTenant->is_default = false;
        $oldDefaultTenant->save();

        $tenant->is_default = true;
        $tenant->save();

        return $tenant;
    }

    /**
     * @param int $id
     * @return Tenant
     */
    public function getTenantByIdWithTrashed(int $id): Tenant
    {
        return $this->tenantModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param Tenant $record
     * @return Tenant
     */
    public function restore(Tenant $record): Tenant
    {
        $record->restore();

        return $this->getTenantById($record->id);
    }
}
