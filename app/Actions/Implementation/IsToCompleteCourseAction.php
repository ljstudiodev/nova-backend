<?php

namespace App\Actions\Implementation;

use App\Actions\Contracts\IsToCompleteCourseActionInterface;
use App\DTO\Repository\Exam\ExamAttemptRepositoryDTO;
use App\DTO\Repository\User\UserProgressRepositoryDTO;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Models\UserProgress;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use App\Repositories\Contracts\User\UserProgressRepositoryInterface;

class IsToCompleteCourseAction implements IsToCompleteCourseActionInterface
{
    /**
     * @param UserProgress $userProgress
     * @param UserProgressRepositoryInterface $repository
     * @return bool
     */
    public function courseCompleteInUserProgress(UserProgress $userProgress, UserProgressRepositoryInterface $repository): bool{
        $course = $userProgress->lesson->node->course()->withTrashed()->first();
        $course->loadMissing('nodes.lessons');

        $allUserProgress = $repository->getUserProgresses(UserProgressRepositoryDTO::fromArray([
            'user_id' => $userProgress->user_id,
            'course_id' => $course->id,
            'perPage' => 'all'
        ]));

        $lessonCount = 0;
        foreach ($course->nodes as $node) {
            $lessonCount += count($node->lessons->toArray());
        }

        if (count($allUserProgress->toArray()) < $lessonCount){
            return false;
        }

        foreach ($allUserProgress as $iteration){
            if ($course->exam || !$iteration->is_completed){
                return false;
            }
        }

        return true;
    }

    /**
     * @param ExamAttemptServiceDTO $dto
     * @param ExamRepositoryInterface $examRepository
     * @return array
     */
    public function courseCompleteInExamAttempt(ExamAttemptServiceDTO $dto, ExamRepositoryInterface $examRepository, ?int $examId = null): array{
        $dtoServiceArray = $dto->toArray();
        $exam = $examRepository->getExamById($examId ?? $dto->exam_id);

        $score = 0;
        foreach ($exam->examQuestions->toArray() as $examQuestion){
            $submitted = $this->normalizeAnswer($dto->answers[$examQuestion['id']] ?? null);
            $expected  = $this->normalizeAnswer($examQuestion['correct_answer']);
            if ($submitted !== [] && $submitted === $expected) {
                $score += $examQuestion['score'];
            }
        }

        $dtoServiceArray['score'] = $score;
        $dtoServiceArray['passed'] = $dtoServiceArray['score'] >= $exam->passing_score;

        return $dtoServiceArray;
    }

    /**
     * @return int[] lista ordenada e sem repetidos; vazia quando não há resposta válida
     */
    private function normalizeAnswer(mixed $answer): array
    {
        $items = is_array($answer) ? $answer : [$answer];

        $normalized = [];
        foreach ($items as $item) {
            $int = filter_var($item, FILTER_VALIDATE_INT);
            if ($int === false) {
                return [];          // item inválido invalida a resposta inteira
            }
            $normalized[] = $int;
        }

        $normalized = array_values(array_unique($normalized));
        sort($normalized);

        return $normalized;
    }
}
