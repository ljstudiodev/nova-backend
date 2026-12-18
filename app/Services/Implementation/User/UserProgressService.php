<?php

namespace App\Services\Implementation\User;

use App\Actions\Contracts\IsToCompleteCourseActionInterface;
use App\DTO\Repository\User\UserProgressRepositoryDTO;
use App\DTO\Service\User\UserProgressServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Events\UserCourseCompletedEvent;
use App\Models\UserProgress;
use App\Repositories\Contracts\User\UserProgressRepositoryInterface;
use App\Services\Contracts\User\UserProgressServiceInterface;
use App\Validators\User\UserProgressValidator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserProgressService implements UserProgressServiceInterface
{
    private UserProgressRepositoryInterface $userProgressRepository;
    private UserProgressValidator $userProgressValidator;
    public function __construct(UserProgressRepositoryInterface $userProgressRepository, UserProgressValidator $userProgressValidator)
    {
        $this->userProgressRepository = $userProgressRepository;
        $this->userProgressValidator = $userProgressValidator;
    }

    public function list(UserProgressServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->userProgressValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = UserProgressRepositoryDTO::fromArray($dtoService->toArray());
        return $this->userProgressRepository->getUserProgresses($dtoRepository);
    }

    public function show(int $id): UserProgress
    {
        return $this->userProgressRepository->getUserProgressById($id);
    }

    public function create(UserProgressServiceDTO $dtoService, IsToCompleteCourseActionInterface $action): UserProgress
    {
        $this->userProgressValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoArray = $dtoService->toArray();
        // Sem is_completed o progresso nasce não concluído; completed_at é sempre do servidor.
        $dtoArray['is_completed'] ??= false;
        $dtoArray['completed_at'] = $dtoArray['is_completed'] ? Carbon::now()->format('Y-m-d H:i:s') : null;
        $dtoRepository = UserProgressRepositoryDTO::fromArray($dtoArray);

        $userProgress = $this->userProgressRepository->create($dtoRepository);

        if ($userProgress->is_completed && $action->courseCompleteInUserProgress($userProgress, $this->userProgressRepository)) {
            UserCourseCompletedEvent::dispatch([
                'user_id' => $userProgress->user_id,
                'course_id' => $userProgress->lesson->node->course_id
            ]);
        }

        return $userProgress;
    }

    public function update(UserProgressServiceDTO $dtoService, int $id, IsToCompleteCourseActionInterface $action): UserProgress
    {
        $this->userProgressValidator->validate(CrudRules::UPDATE, $dtoService);

        $userProgress = $this->userProgressRepository->getUserProgressById($id);

        $dtoServiceArray = $dtoService->toUpdateArray();
        if (!$userProgress->completed_at && ($userProgress->is_completed || $dtoService->is_completed)) {
            $dtoServiceArray['completed_at'] = Carbon::now()->format('Y-m-d H:i:s');
        }
        $dtoRepository = UserProgressRepositoryDTO::fromArray($dtoServiceArray);

        $userProgress = $this->userProgressRepository->update($dtoRepository, $userProgress);

        if ($action->courseCompleteInUserProgress($userProgress, $this->userProgressRepository)) {
            UserCourseCompletedEvent::dispatch([
                'user_id' => $userProgress->user_id,
                'course_id' => $userProgress->lesson->node->course_id
            ]);
        }

        return $userProgress;
    }

    public function delete(int $id): UserProgress
    {
        $userProgress = $this->userProgressRepository->getUserProgressById($id);
        $this->userProgressRepository->delete($userProgress);
        return $userProgress;
    }

    /**
     * @param int $id
     * @return UserProgress
     * @throws ConflictHttpException
     */
    public function restore(int $id): UserProgress
    {
        $record = $this->userProgressRepository->getUserProgressByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("UserProgress $id is not deleted.");
        }

        if ($record->lesson()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Lesson of UserProgress $id is deleted. Restore the lesson first.");
        }

        return $this->userProgressRepository->restore($record);
    }
}
