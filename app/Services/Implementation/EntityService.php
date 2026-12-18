<?php

namespace App\Services\Implementation;

use App\DTO\Repository\EntityRepositoryDTO;
use App\DTO\Service\EntityServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Entity;
use App\Repositories\Contracts\EntityRepositoryInterface;
use App\Services\Contracts\EntityServiceInterface;
use App\Traits\DispatchesMediaBlobDeletesTrait;
use App\Validators\EntityValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EntityService implements EntityServiceInterface
{
    use DispatchesMediaBlobDeletesTrait;

    /** flag do request => coluna cujo blob é apagado. */
    private const REMOVABLE_MEDIA = [
        'remove_logo' => 'logo',
    ];

    private EntityRepositoryInterface $entityRepository;
    private EntityValidator $entityValidator;

    public function __construct(EntityRepositoryInterface $repository, EntityValidator $entityValidator)
    {
        $this->entityRepository = $repository;
        $this->entityValidator = $entityValidator;
    }

    public function list(EntityServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->entityValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = EntityRepositoryDTO::fromArray($dtoService->toArray());
        return $this->entityRepository->getEntities($dtoRepository);
    }

    public function create(EntityServiceDTO $dtoService): Entity
    {
        $this->entityValidator->validate(CrudRules::CREATE, $dtoService);
        $data = $dtoService->toArray();
        $dtoRepository = EntityRepositoryDTO::fromArray($data);
        return $this->entityRepository->create($dtoRepository);
    }

    public function show(int $id): Entity
    {
        return $this->entityRepository->getEntityById($id);
    }

    public function update(EntityServiceDTO $dtoService, int $id): Entity
    {
        $this->entityValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $entity = $this->entityRepository->getEntityById($id);

        $data = $this->withoutMediaFlags($dtoService->toUpdateArray(), self::REMOVABLE_MEDIA);

        $updated = $this->entityRepository->update(EntityRepositoryDTO::fromArray($data), $entity);

        // remove_logo = true: apagamos o blob no Azure; o webhook (BlobDeleted) zera a coluna.
        $this->dispatchMediaBlobDeletes($entity, $dtoService, self::REMOVABLE_MEDIA);

        return $updated;
    }

    public function delete(int $id): void
    {
        $entity = $this->entityRepository->getEntityById($id);
        $this->entityRepository->delete($entity);
    }

    /**
     * @param int $id
     * @return Entity
     * @throws ConflictHttpException
     */
    public function restore(int $id): Entity
    {
        $record = $this->entityRepository->getEntityByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Entity $id is not deleted.");
        }

        return $this->entityRepository->restore($record);
    }
}
