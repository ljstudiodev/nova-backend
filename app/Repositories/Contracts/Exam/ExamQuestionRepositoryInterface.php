<?php

namespace App\Repositories\Contracts\Exam;

use App\DTO\Repository\Exam\ExamQuestionRepositoryDTO;
use App\Models\ExamQuestion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ExamQuestionRepositoryInterface
{
    public function getExamQuestions(ExamQuestionRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getExamQuestionById(int $id): ExamQuestion;
    public function create(ExamQuestionRepositoryDTO $dto): ExamQuestion;
    public function update(ExamQuestionRepositoryDTO $dto, ExamQuestion $examQuestion): ExamQuestion;
    public function delete(ExamQuestion $examQuestion): void;
    public function getExamQuestionByIdWithTrashed(int $id): ExamQuestion;
    public function restore(ExamQuestion $record): ExamQuestion;
}
