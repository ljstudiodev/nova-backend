<?php

namespace App\Services\Implementation;

use App\DTO\Repository\TenantRepositoryDTO;
use App\DTO\Service\TenantServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\Contracts\TenantServiceInterface;
use App\Traits\DispatchesMediaBlobDeletesTrait;
use App\Validators\TenantValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class TenantService implements TenantServiceInterface
{
    use DispatchesMediaBlobDeletesTrait;

    /** flag do request => coluna cujo blob é apagado. */
    private const REMOVABLE_MEDIA = [
        'remove_logo' => 'logo',
        'remove_icon' => 'icon',
        'remove_video_intro' => 'video_path',
    ];

    private TenantRepositoryInterface $tenantRepository;
    private TenantValidator $tenantValidator;

    public function __construct(TenantRepositoryInterface $tenantRepository, TenantValidator $tenantValidator)
    {
        $this->tenantRepository = $tenantRepository;
        $this->tenantValidator = $tenantValidator;
    }

    public function list(TenantServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->tenantValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = TenantRepositoryDTO::fromArray($dtoService->toArray());
        return $this->tenantRepository->getTenants($dtoRepository);
    }

    public function show(int $id): Tenant
    {
        return $this->tenantRepository->getTenantById($id);
    }

    public function getDefault(): Tenant
    {
        return $this->tenantRepository->getDefaultTenant();
    }

    public function changeDefaultTenant(int $id): Tenant
    {
        $tenant = $this->tenantRepository->getTenantById($id);
        return $this->tenantRepository->changeDefaultTenant($tenant);
    }

    public function getTenantByUserId(int $userId): Tenant
    {
        $this->tenantValidator->validate(CustomRules::GET_TENANT_BY_USER, null, $userId);

        $dtoRepository = TenantRepositoryDTO::fromArray(['user_id' => $userId]);
        return $this->tenantRepository->getTenantByUserId($dtoRepository) ?? $this->tenantRepository->getDefaultTenant();
    }

    public function create(TenantServiceDTO $dtoService): Tenant
    {
        $this->tenantValidator->validate(CrudRules::CREATE, $dtoService);

        $data = $dtoService->toArray();

        $dtoRepository = TenantRepositoryDTO::fromArray($data);
        return $this->tenantRepository->create($dtoRepository);
    }

    public function update(TenantServiceDTO $dtoService, int $id): Tenant
    {
        $this->tenantValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $tenant = $this->tenantRepository->getTenantById($id);

        $data = $this->withoutMediaFlags($dtoService->toUpdateArray(), self::REMOVABLE_MEDIA);

        $updated = $this->tenantRepository->update(TenantRepositoryDTO::fromArray($data), $tenant);

        // remove_* = true: apagamos o blob no Azure; o webhook (BlobDeleted) zera a coluna.
        $this->dispatchMediaBlobDeletes($tenant, $dtoService, self::REMOVABLE_MEDIA);

        return $updated;
    }

    public function delete(int $id): void
    {
        $this->tenantValidator->validate(CustomRules::DELETE_TENANT, null, $id);
        $tenant = $this->tenantRepository->getTenantById($id);
        $this->tenantRepository->delete($tenant);
    }

    /**
     * @param int $id
     * @return Tenant
     * @throws ConflictHttpException
     */
    public function restore(int $id): Tenant
    {
        $record = $this->tenantRepository->getTenantByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Tenant $id is not deleted.");
        }

        return $this->tenantRepository->restore($record);
    }
}
