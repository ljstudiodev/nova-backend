<?php

namespace App\Actions\Contracts;

use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Models\UserProgress;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use App\Repositories\Contracts\User\UserProgressRepositoryInterface;

interface IsToCompleteCourseActionInterface
{
    public function courseCompleteInUserProgress(UserProgress $userProgress, UserProgressRepositoryInterface $repository): bool;
    public function courseCompleteInExamAttempt(ExamAttemptServiceDTO $dto, ExamRepositoryInterface $examRepository, ?int $examId = null): array;
}
