<?php

namespace App\Services\Implementation;

use App\DTO\Repository\TrainingRepositoryDTO;
use App\DTO\Service\TrainingServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Training;
use App\Repositories\Contracts\TrainingRepositoryInterface;
use App\Services\Contracts\TrainingServiceInterface;
use App\Validators\TrainingValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class TrainingService implements TrainingServiceInterface
{
    private TrainingRepositoryInterface $trainingRepository;
    private TrainingValidator $trainingValidator;
    public function __construct(TrainingRepositoryInterface $trainingRepository, TrainingValidator $trainingValidator)
    {
        $this->trainingRepository = $trainingRepository;
        $this->trainingValidator = $trainingValidator;
    }

    /**
     * @param TrainingServiceDTO $dtoService
     * @return LengthAwarePaginator
     */
    public function list(TrainingServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->trainingValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = TrainingRepositoryDTO::fromArray($dtoService->toArray());
        return $this->trainingRepository->getTrainings($dtoRepository);
    }

    /**
     * @param int $id
     * @return Training
     */
    public function show(int $id): Training
    {
        return $this->trainingRepository->getTrainingById($id);
    }

    /**
     * @param TrainingServiceDTO $dtoService
     * @return Training
     */
    public function create(TrainingServiceDTO $dtoService): Training
    {
        $this->trainingValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = TrainingRepositoryDTO::fromArray($dtoService->toArray());
        return $this->trainingRepository->create($dtoRepository);
    }

    /**
     * @param TrainingServiceDTO $dtoService
     * @param int $id
     * @return Training
     */
    public function update(TrainingServiceDTO $dtoService, int $id): Training
    {
        $this->trainingValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $dtoRepository = TrainingRepositoryDTO::fromArray($dtoService->toUpdateArray());
        $training = $this->trainingRepository->getTrainingById($id);
        return $this->trainingRepository->update($dtoRepository, $training);
    }

    /**
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $training = $this->trainingRepository->getTrainingById($id);
        $this->trainingRepository->delete($training);
    }

    /**
     * @param int $id
     * @return Training
     * @throws ConflictHttpException
     */
    public function restore(int $id): Training
    {
        $record = $this->trainingRepository->getTrainingByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Training $id is not deleted.");
        }

        if ($record->entity()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Entity of Training $id is deleted. Restore the entity first.");
        }

        return $this->trainingRepository->restore($record);
    }
}
