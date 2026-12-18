<?php

namespace App\Services\Contracts\Exam;

use App\Actions\Contracts\IsToCompleteCourseActionInterface;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Models\ExamAttempt;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ExamAttemptServiceInterface
{
    public function list(ExamAttemptServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): ExamAttempt;
    public function create(ExamAttemptServiceDTO $dtoService, ?IsToCompleteCourseActionInterface $action, ?ExamRepositoryInterface $examRepository): ExamAttempt;
    public function update(ExamAttemptServiceDTO $dtoService, int $id, ?IsToCompleteCourseActionInterface $action, ?ExamRepositoryInterface $examRepository): ExamAttempt;
    public function delete(int $id): ExamAttempt;
    public function restore(int $id): ExamAttempt;
}
