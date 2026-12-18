<?php

namespace App\Services\Contracts;

use App\DTO\Service\LessonServiceDTO;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface LessonServiceInterface
{
    public function list(LessonServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(LessonServiceDTO $dto, int $id): Lesson;
    public function create(LessonServiceDTO $dtoService): Lesson;
    public function update(LessonServiceDTO $dtoService, int $id): Lesson;
    public function delete(int $id): void;
    public function restore(int $id): Lesson;
}
