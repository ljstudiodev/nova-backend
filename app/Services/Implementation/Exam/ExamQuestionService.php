<?php

namespace App\Services\Implementation\Exam;

use App\DTO\Repository\Exam\ExamQuestionRepositoryDTO;
use App\DTO\Service\Exam\ExamQuestionServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\ExamQuestion;
use App\Repositories\Contracts\Exam\ExamQuestionRepositoryInterface;
use App\Services\Contracts\Exam\ExamQuestionServiceInterface;
use App\Validators\Exam\ExamQuestionValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ExamQuestionService implements ExamQuestionServiceInterface
{
    private ExamQuestionRepositoryInterface $examQuestionRepository;
    private ExamQuestionValidator $examQuestionValidator;
    public function __construct(ExamQuestionRepositoryInterface $examQuestionRepository, ExamQuestionValidator $examQuestionValidator)
    {
        $this->examQuestionRepository = $examQuestionRepository;
        $this->examQuestionValidator = $examQuestionValidator;
    }

    public function list(ExamQuestionServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->examQuestionValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = ExamQuestionRepositoryDTO::fromArray($dtoService->toArray());
        return $this->examQuestionRepository->getExamQuestions($dtoRepository);
    }

    public function show(int $id): ExamQuestion
    {
        return $this->examQuestionRepository->getExamQuestionById($id);
    }

    public function create(ExamQuestionServiceDTO $dtoService): ExamQuestion
    {
        $this->examQuestionValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = ExamQuestionRepositoryDTO::fromArray($dtoService->toArray());
        return $this->examQuestionRepository->create($dtoRepository);
    }

    public function update(ExamQuestionServiceDTO $dtoService, int $id): ExamQuestion
    {
        $this->examQuestionValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $dtoRepository = ExamQuestionRepositoryDTO::fromArray($dtoService->toUpdateArray());
        $examQuestion = $this->examQuestionRepository->getExamQuestionById($id);
        return $this->examQuestionRepository->update($dtoRepository, $examQuestion);
    }

    public function delete(int $id): void
    {
        $examQuestion = $this->examQuestionRepository->getExamQuestionById($id);
        $this->examQuestionRepository->delete($examQuestion);
    }

    /**
     * @param int $id
     * @return ExamQuestion
     * @throws ConflictHttpException
     */
    public function restore(int $id): ExamQuestion
    {
        $record = $this->examQuestionRepository->getExamQuestionByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("ExamQuestion $id is not deleted.");
        }

        if ($record->exam()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Exam of ExamQuestion $id is deleted. Restore the exam first.");
        }

        return $this->examQuestionRepository->restore($record);
    }
}
