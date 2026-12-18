<?php

namespace App\Repositories\Contracts\Exam;

use App\DTO\Repository\Exam\ExamRepositoryDTO;
use App\Models\Exam;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

Interface ExamRepositoryInterface
{
    public function create(ExamRepositoryDTO $dto): Exam;
    public function getExams(ExamRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getExamById(int $id): Exam;
    public function update(ExamRepositoryDTO $dto, Exam $exam): Exam;
    public function delete(Exam $exam): void;
    public function getExamByIdWithTrashed(int $id): Exam;
    public function restore(Exam $record): Exam;
}
