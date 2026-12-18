<?php

namespace App\Repositories\Contracts\Exam;

use App\DTO\Repository\Exam\ExamAttemptRepositoryDTO;
use App\Models\ExamAttempt;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ExamAttemptRepositoryInterface
{
    public function getExamAttempts(ExamAttemptRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getExamAttemptById(int $id): ExamAttempt;
    public function create(ExamAttemptRepositoryDTO $dto): ExamAttempt;
    public function update(ExamAttemptRepositoryDTO $dto, ExamAttempt $examAttempt): ExamAttempt;
    public function delete(ExamAttempt $examAttempt): void;
    public function getExamAttemptByIdWithTrashed(int $id): ExamAttempt;
    public function restore(ExamAttempt $record): ExamAttempt;
}
