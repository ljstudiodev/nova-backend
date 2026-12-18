<?php

namespace App\Services\Implementation;

use App\DTO\Repository\Lesson\LessonRepositoryDTO;
use App\DTO\Service\LessonServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Lesson;
use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Services\Contracts\LessonServiceInterface;
use App\Traits\DispatchesMediaBlobDeletesTrait;
use App\Validators\LessonValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class LessonService implements LessonServiceInterface
{
    use DispatchesMediaBlobDeletesTrait;

    /** flag do request => coluna cujo blob é apagado. */
    private const REMOVABLE_MEDIA = [
        'remove_thumbnail' => 'thumbnail_path',
        'remove_video' => 'video_path',
    ];

    private LessonRepositoryInterface $lessonRepository;
    private LessonValidator $lessonValidator;

    public function __construct(LessonRepositoryInterface $lessonRepository, LessonValidator $lessonValidator){
        $this->lessonRepository = $lessonRepository;
        $this->lessonValidator = $lessonValidator;
    }

    /**
     * @param LessonServiceDTO $dtoService
     * @return LengthAwarePaginator
     */
    public function list(LessonServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->lessonValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = LessonRepositoryDTO::fromArray($dtoService->toArray());
        return $this->lessonRepository->getLessons($dtoRepository);
    }

    /**
     * @param LessonServiceDTO $dto
     * @return Lesson
     * @throws ValidationException
     */
    public function show(LessonServiceDTO $dto, int $id): Lesson
    {
        $this->lessonValidator->validate(CrudRules::GET, $dto);
        $dtoRepository = LessonRepositoryDTO::fromArray($dto->toArray());
        return $this->lessonRepository->showLessonById($dtoRepository, $id);
    }

    /**
     * @param LessonServiceDTO $dtoService
     * @return Lesson
     * @throws Throwable
     */
    public function create(LessonServiceDTO $dtoService): Lesson
    {
        $this->lessonValidator->validate(CrudRules::CREATE, $dtoService);

        $dtoServiceArray = $dtoService->toArray();


        $maxOrder = Lesson::where('node_id', $dtoService->node_id)->max('order') ?? 0;
        $dtoServiceArray['order'] = $maxOrder + 1;

        $dtoRepository = LessonRepositoryDTO::fromArray($dtoServiceArray);
        return $this->lessonRepository->create($dtoRepository);
    }

    /**
     * @param LessonServiceDTO $dtoService
     * @param int $id
     * @return Lesson
     * @throws Throwable
     */
    public function update(LessonServiceDTO $dtoService, int $id): Lesson
    {
        $this->lessonValidator->validate(CrudRules::UPDATE, $dtoService, $id);

        $lesson = $this->lessonRepository->getLessonById($id);
        $oldOrder = $lesson->order;
        $newOrder = $dtoService->order ?? $oldOrder;

        if ($oldOrder !== $newOrder && $oldOrder !== null && $newOrder !== null) {
            $this->lessonRepository->syncOrderLessonsOnUpdate($lesson->node_id, $oldOrder, $newOrder);
        }

        $data = $this->withoutMediaFlags($dtoService->toUpdateArray(), self::REMOVABLE_MEDIA);
        unset($data['attachment_to_delete_ids']);

        $updated = $this->lessonRepository->update(LessonRepositoryDTO::fromArray($data), $lesson);

        // remove_* = true: apagamos o blob no Azure; o webhook (BlobDeleted) zera a coluna.
        $this->dispatchMediaBlobDeletes($lesson, $dtoService, self::REMOVABLE_MEDIA);
        $this->dispatchAttachmentBlobDeletes($lesson, $dtoService->attachment_to_delete_ids);

        return $updated;
    }

    /**
     * Apaga o blob dos anexos da aula pedidos em attachment_to_delete_ids. A linha em
     * lesson_attachments é removida pelo webhook (BlobDeleted), não aqui.
     *
     * @param Lesson $lesson
     * @param array|null $ids
     * @return void
     */
    private function dispatchAttachmentBlobDeletes(Lesson $lesson, ?array $ids): void
    {
        if (empty($ids)) {
            return;
        }

        foreach ($this->lessonRepository->getAttachmentsByIds($lesson, $ids) as $attachment) {
            $this->dispatchBlobDelete($attachment->file_path);
        }
    }

    /**
     * @param int $id
     * @return void
     * @throws Throwable
     */
    public function delete(int $id): void
    {
        $lesson = $this->lessonRepository->getLessonById($id);

        $this->lessonRepository->deleteAttachments($lesson);
        $this->lessonRepository->delete($lesson);
        $this->lessonRepository->decrementLessonOrder($lesson->node_id, $lesson->order);
    }

    /**
     * @param int $id
     * @return Lesson
     * @throws ConflictHttpException
     * @throws Throwable
     */
    public function restore(int $id): Lesson
    {
        return DB::transaction(function () use ($id) {
            $lesson = $this->lessonRepository->getLessonByIdWithTrashed($id);

            if (!$lesson->trashed()) {
                throw new ConflictHttpException("Lesson $id is not deleted.");
            }

            if ($lesson->node()->withTrashed()->first()?->trashed()) {
                throw new ConflictHttpException("Node of lesson $id is deleted. Restore the node first.");
            }

            return $this->lessonRepository->restore($lesson);
        });
    }
}
