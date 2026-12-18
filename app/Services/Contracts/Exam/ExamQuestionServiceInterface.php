<?php

namespace App\Services\Contracts\Exam;

use App\DTO\Service\Exam\ExamQuestionServiceDTO;
use App\Models\ExamQuestion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ExamQuestionServiceInterface
{
    public function list(ExamQuestionServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): ExamQuestion;
    public function create(ExamQuestionServiceDTO $dtoService): ExamQuestion;
    public function update(ExamQuestionServiceDTO $dtoService, int $id): ExamQuestion;
    public function delete(int $id): void;
    public function restore(int $id): ExamQuestion;
}
