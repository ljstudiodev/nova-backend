<?php

namespace App\Services\Implementation\Exam;

use App\Actions\Contracts\IsToCompleteCourseActionInterface;
use App\DTO\Repository\Exam\ExamAttemptRepositoryDTO;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Enums\AchievementMetrics;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Events\UserAchievementMetricCheckEvent;
use App\Events\UserCourseCompletedEvent;
use App\Models\ExamAttempt;
use App\Repositories\Contracts\Exam\ExamAttemptRepositoryInterface;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use App\Services\Contracts\Exam\ExamAttemptServiceInterface;
use App\Validators\Exam\ExamAttemptValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ExamAttemptService implements ExamAttemptServiceInterface
{
    private ExamAttemptRepositoryInterface $examAttemptRepository;
    private ExamAttemptValidator $examAttemptValidator;
    public function __construct(ExamAttemptRepositoryInterface $examAttemptRepository, ExamAttemptValidator $examAttemptValidator){
        $this->examAttemptRepository = $examAttemptRepository;
        $this->examAttemptValidator = $examAttemptValidator;
    }

    public function list(ExamAttemptServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->examAttemptValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = ExamAttemptRepositoryDTO::fromArray($dtoService->toArray());
        return $this->examAttemptRepository->getExamAttempts($dtoRepository);
    }

    public function show(int $id): ExamAttempt
    {
        return $this->examAttemptRepository->getExamAttemptById($id);
    }

    public function create(ExamAttemptServiceDTO $dtoService, ?IsToCompleteCourseActionInterface $action, ?ExamRepositoryInterface $examRepository): ExamAttempt
    {
        $this->examAttemptValidator->validate(CrudRules::CREATE, $dtoService);

        $lastAttemptNumber = $this->examAttemptRepository->getExamAttempts(ExamAttemptRepositoryDTO::fromArray([
            'exam_id' => $dtoService->exam_id,
            'user_id' => $dtoService->user_id,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::DESC
        ]))->first()?->attempt_number;

        $dtoServiceArray = $action->courseCompleteInExamAttempt($dtoService, $examRepository);

        if ($lastAttemptNumber) {
            $dtoServiceArray['attempt_number'] += $lastAttemptNumber;
        }

        $dtoRepository = ExamAttemptRepositoryDTO::fromArray($dtoServiceArray);
        $examAttempt = $this->examAttemptRepository->create($dtoRepository);

        if ($dtoRepository->passed) {
            $this->dispatchExamAchievementChecks($examAttempt);
        }

        if ($examAttempt->exam->course_id && $dtoRepository->passed) {
            UserCourseCompletedEvent::dispatch([
                'user_id' => $examAttempt->user->id,
                'course_id' => $examAttempt->exam->course_id
            ]);
        }

        return $examAttempt;
    }

    public function update(ExamAttemptServiceDTO $dtoService, int $id, ?IsToCompleteCourseActionInterface $action, ?ExamRepositoryInterface $examRepository): ExamAttempt
    {
        $this->examAttemptValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $examAttempt = $this->examAttemptRepository->getExamAttemptById($id);

        $dtoServiceArray = $action->courseCompleteInExamAttempt($dtoService, $examRepository, $examAttempt->exam_id);
        // A action devolve o array completo (com nulls); so seguem o que veio na request + score/passed calculados.
        $dtoServiceArray = array_intersect_key($dtoServiceArray, array_flip([...$dtoService->sent, 'score', 'passed']));

        $dtoRepository = ExamAttemptRepositoryDTO::fromArray($dtoServiceArray);
        $examAttempt = $this->examAttemptRepository->update($dtoRepository, $examAttempt);

        if ($dtoRepository->passed) {
            $this->dispatchExamAchievementChecks($examAttempt);
        }

        if ($examAttempt->exam->course_id && $dtoRepository->passed) {
            UserCourseCompletedEvent::dispatch([
                'user_id' => $examAttempt->user->id,
                'course_id' => $examAttempt->exam->course_id
            ]);
        }

        return $examAttempt;
    }

    /**
     * @param int $id
     * @return void
     */
    public function delete(int $id): ExamAttempt
    {
        $examAttempt = $this->examAttemptRepository->getExamAttemptById($id);
        $this->examAttemptRepository->delete($examAttempt);
        return $examAttempt;
    }

    /**
     * @param int $id
     * @return ExamAttempt
     * @throws ConflictHttpException
     */
    public function restore(int $id): ExamAttempt
    {
        $record = $this->examAttemptRepository->getExamAttemptByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("ExamAttempt $id is not deleted.");
        }

        if ($record->exam()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Exam of ExamAttempt $id is deleted. Restore the exam first.");
        }

        return $this->examAttemptRepository->restore($record);
    }

    private function dispatchExamAchievementChecks(ExamAttempt $examAttempt): void
    {
        UserAchievementMetricCheckEvent::dispatch([
            'user_id' => $examAttempt->user->id,
            'metric' => AchievementMetrics::EXAMS_PASSED
        ]);

        UserAchievementMetricCheckEvent::dispatch([
            'user_id' => $examAttempt->user->id,
            'metric' => AchievementMetrics::EXAM_MIN_SCORE,
            'score' => $examAttempt->score
        ]);
    }
}
