<?php

namespace App\Services\Implementation\Exam;

use App\DTO\Repository\Exam\ExamRepositoryDTO;
use App\DTO\Service\Exam\ExamServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Exam;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use App\Services\Contracts\Exam\ExamServiceInterface;
use App\Validators\Exam\ExamValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ExamService implements ExamServiceInterface
{
    private ExamRepositoryInterface $examRepository;
    private ExamValidator $examValidator;
    public function __construct(ExamRepositoryInterface $examRepository, ExamValidator $examValidator)
    {
        $this->examRepository = $examRepository;
        $this->examValidator = $examValidator;
    }

    public function list(ExamServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->examValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = ExamRepositoryDTO::fromArray($dtoService->toArray());
        return $this->examRepository->getExams($dtoRepository);
    }

    public function show(int $id): Exam
    {
        return $this->examRepository->getExamById($id);
    }

    public function create(ExamServiceDTO $dtoService): Exam
    {
        $this->examValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = ExamRepositoryDTO::fromArray($dtoService->toArray());
        return $this->examRepository->create($dtoRepository);
    }

    public function update(ExamServiceDTO $dtoService, int $id): Exam
    {
        $this->examValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $dtoRepository = ExamRepositoryDTO::fromArray($dtoService->toUpdateArray());
        $exam = $this->examRepository->getExamById($id);
        return $this->examRepository->update($dtoRepository, $exam);
    }

    public function delete(int $id): void
    {
        $exam = $this->examRepository->getExamById($id);
        $this->examRepository->delete($exam);
    }

    /**
     * @param int $id
     * @return Exam
     * @throws ConflictHttpException
     */
    public function restore(int $id): Exam
    {
        $record = $this->examRepository->getExamByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Exam $id is not deleted.");
        }

        if ($record->course()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Course of Exam $id is deleted. Restore the course first.");
        }

        if ($record->node()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Node of Exam $id is deleted. Restore the node first.");
        }

        return $this->examRepository->restore($record);
    }
}
