<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\Lesson\LessonAttachmentRepositoryDTO;
use App\DTO\Repository\Lesson\LessonRepositoryDTO;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface LessonRepositoryInterface
{
    public function create(LessonRepositoryDTO $dto): Lesson;
    public function getLessons(LessonRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getLessonById(int $id): Lesson;
    public function showLessonById(LessonRepositoryDTO $dto, int $id): Lesson;
    public function update(LessonRepositoryDTO $dto, Lesson $lesson): Lesson;
    public function delete(Lesson $lesson): void;
    public function deleteAttachments(Lesson $lesson): void;
    public function getAttachmentsByIds(Lesson $lesson, array $ids): Collection;
    public function syncOrderLessonsOnUpdate(int $nodeId, int $oldOrder, int $newOrder): void;
    public function decrementLessonOrder(int $nodeId, int $deletedOrder): void;
    public function getLessonByIdWithTrashed(int $id): Lesson;
    public function findLessonByIdWithTrashed(int $id): ?Lesson;
    public function restore(Lesson $record): Lesson;
}
