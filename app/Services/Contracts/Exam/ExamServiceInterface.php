<?php

namespace App\Services\Contracts\Exam;

use App\DTO\Service\Exam\ExamServiceDTO;
use App\Models\Exam;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

Interface ExamServiceInterface
{
    public function list(ExamServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): Exam;
    public function create(ExamServiceDTO $dtoService): Exam;
    public function update(ExamServiceDTO $dtoService, int $id): Exam;
    public function delete(int $id): void;
    public function restore(int $id): Exam;
}
