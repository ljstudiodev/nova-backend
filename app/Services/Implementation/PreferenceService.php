<?php

namespace App\Services\Implementation;

use App\DTO\Repository\Preference\PreferenceRepositoryDTO;
use App\DTO\Service\Preference\PreferenceBatchServiceDTO;
use App\DTO\Service\Preference\PreferenceServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Preference;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use App\Services\Contracts\PreferenceServiceInterface;
use App\Validators\PreferenceValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PreferenceService implements PreferenceServiceInterface
{
    private PreferenceRepositoryInterface $preferenceRepository;
    private PreferenceValidator $preferenceValidator;

    public function __construct(PreferenceRepositoryInterface $preferenceRepository, PreferenceValidator $preferenceValidator)
    {
        $this->preferenceRepository = $preferenceRepository;
        $this->preferenceValidator = $preferenceValidator;
    }

    public function list(PreferenceServiceDTO $dtoService): \Illuminate\Database\Eloquent\Collection|LengthAwarePaginator{
        $this->preferenceValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = PreferenceRepositoryDTO::fromArray($dtoService->toArray());
        return $this->preferenceRepository->getPreferences($dtoRepository);
    }

    public function show(int $id): Preference{
        return $this->preferenceRepository->getPreferenceById($id);
    }

    public function create(PreferenceServiceDTO $dtoService): Preference{
        $this->preferenceValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoServiceArray = $dtoService->toArray();
        $dtoServiceArray['training_type'] = $dtoService->training_type;
        $dtoRepository = PreferenceRepositoryDTO::fromArray($dtoServiceArray);
        return $this->preferenceRepository->create($dtoRepository);
    }

    public function update(PreferenceServiceDTO $dtoService, int $id): Preference{
        $this->preferenceValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $dtoRepository = PreferenceRepositoryDTO::fromArray($dtoService->toUpdateArray());
        $preference = $this->preferenceRepository->getPreferenceById($id);
        return $this->preferenceRepository->update($dtoRepository, $preference);
    }

    public function delete(int $id): void{
        $preference = $this->preferenceRepository->getPreferenceById($id);
        $this->preferenceRepository->delete($preference);
    }

    public function createBatch(PreferenceBatchServiceDTO $dto): Collection{
        return DB::transaction(function () use ($dto) {
            $preferences = [];

            foreach ($dto->training_types as $trainingType) {
                $preferences[] = [
                    'user_id' => $dto->user_id,
                    'training_type' => $trainingType,
                    'entity_id' => null,
                ];
            }

            foreach ($dto->entity_ids as $entityId) {
                $preferences[] = [
                    'user_id' => $dto->user_id,
                    'entity_id' => $entityId,
                    'training_type' => null,
                ];
            }

            return $this->preferenceRepository->createBatch($preferences);
        });
    }

    /**
     * @param int $id
     * @return Preference
     * @throws ConflictHttpException
     */
    public function restore(int $id): Preference
    {
        $record = $this->preferenceRepository->getPreferenceByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Preference $id is not deleted.");
        }

        if ($record->user()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("User of Preference $id is deleted. Restore the user first.");
        }

        if ($record->entity()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Entity of Preference $id is deleted. Restore the entity first.");
        }

        return $this->preferenceRepository->restore($record);
    }
}
