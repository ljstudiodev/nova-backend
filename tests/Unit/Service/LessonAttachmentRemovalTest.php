<?php

namespace Service;

use App\DTO\Service\LessonServiceDTO;
use App\Jobs\AzureBlobDeleteJob;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Services\Contracts\LessonServiceInterface;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionProperty;
use Tests\TestCase;

/**
 * attachment_to_delete_ids no update da aula: apaga o blob de cada anexo pedido
 * (AzureBlobDeleteJob) e deixa a linha em lesson_attachments para o webhook remover.
 */
class LessonAttachmentRemovalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure.container' => 'container',
            'filesystems.disks.azure_public.container' => 'container-public',
        ]);
    }

    private function filePath(Lesson $lesson, int $n): string
    {
        return "/blobServices/default/containers/container/blobs/lessons/{$lesson->id}/lesson_attachments/file{$n}_2026-01-01.pdf";
    }

    /** @return array{0: Lesson, 1: LessonAttachment[]} */
    private function lessonWithAttachments(int $amount = 3): array
    {
        $lesson = Lesson::factory()->create();
        $attachments = [];

        for ($n = 1; $n <= $amount; $n++) {
            $attachments[$n] = $lesson->attachments()->create([
                'name' => "file{$n}.pdf",
                'file_path' => $this->filePath($lesson, $n),
            ]);
        }

        return [$lesson, $attachments];
    }

    private function update(Lesson $lesson, array $data): Lesson
    {
        return app(LessonServiceInterface::class)->update(LessonServiceDTO::fromArray($data), $lesson->id);
    }

    /** @return string[] */
    private function pushedBlobPaths(): array
    {
        $paths = [];
        Queue::assertPushed(AzureBlobDeleteJob::class, function (AzureBlobDeleteJob $job) use (&$paths) {
            $dto = (new ReflectionProperty($job, 'dto'))->getValue($job);
            $paths[] = $dto->blobPath;
            $this->assertSame('azure', $dto->disk);

            return true;
        });
        sort($paths);

        return $paths;
    }

    #[Test]
    public function it_deletes_only_the_blobs_of_the_requested_attachments_and_leaves_the_rows_to_the_webhook(): void
    {
        Queue::fake();
        [$lesson, $attachments] = $this->lessonWithAttachments();

        $updated = $this->update($lesson, [
            'name' => 'Renamed lesson',
            'attachment_to_delete_ids' => [$attachments[1]->id, $attachments[3]->id],
        ]);

        $this->assertSame([
            "lessons/{$lesson->id}/lesson_attachments/file1_2026-01-01.pdf",
            "lessons/{$lesson->id}/lesson_attachments/file3_2026-01-01.pdf",
        ], $this->pushedBlobPaths());
        Queue::assertPushed(AzureBlobDeleteJob::class, 2);

        $this->assertSame('Renamed lesson', $updated->name);
        $this->assertSame(3, LessonAttachment::where('lesson_id', $lesson->id)->count(), 'rows are removed by the webhook, not here');
    }

    public static function nothingToDelete(): array
    {
        return [
            'null' => [['attachment_to_delete_ids' => null]],
            'empty array' => [['attachment_to_delete_ids' => []]],
            'omitted' => [[]],
        ];
    }

    #[Test]
    #[DataProvider('nothingToDelete')]
    public function null_empty_or_omitted_ids_delete_nothing(array $extra): void
    {
        Queue::fake();
        [$lesson] = $this->lessonWithAttachments();

        $this->update($lesson, array_merge(['name' => 'Renamed lesson'], $extra));

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
        $this->assertSame(3, LessonAttachment::where('lesson_id', $lesson->id)->count());
    }

    #[Test]
    public function an_attachment_with_an_unknown_file_path_is_ignored_but_the_others_are_deleted(): void
    {
        Queue::fake();
        [$lesson, $attachments] = $this->lessonWithAttachments(2);
        $attachments[1]->update(['file_path' => 'https://elsewhere.example/file.pdf']);

        $this->update($lesson, ['attachment_to_delete_ids' => [$attachments[1]->id, $attachments[2]->id]]);

        $this->assertSame(["lessons/{$lesson->id}/lesson_attachments/file2_2026-01-01.pdf"], $this->pushedBlobPaths());
        Queue::assertPushed(AzureBlobDeleteJob::class, 1);
    }

    #[Test]
    public function an_attachment_id_from_another_lesson_is_rejected_and_nothing_is_deleted(): void
    {
        Queue::fake();
        [$lesson] = $this->lessonWithAttachments(1);
        [, $otherAttachments] = $this->lessonWithAttachments(1);

        try {
            $this->update($lesson, ['attachment_to_delete_ids' => [$otherAttachments[1]->id]]);
            $this->fail('An attachment from another lesson was accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attachment_to_delete_ids.0', $e->errors());
        }

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function an_already_deleted_attachment_id_is_rejected(): void
    {
        Queue::fake();
        [$lesson, $attachments] = $this->lessonWithAttachments(1);
        $attachments[1]->delete();

        $this->expectException(ValidationException::class);

        $this->update($lesson, ['attachment_to_delete_ids' => [$attachments[1]->id]]);
    }

    public static function invalidIds(): array
    {
        return [
            'not an array' => ['abc'],
            'non integer item' => [['x']],
            'duplicated ids' => [[1, 1]],
        ];
    }

    #[Test]
    #[DataProvider('invalidIds')]
    public function invalid_ids_are_rejected(mixed $ids): void
    {
        Queue::fake();
        [$lesson] = $this->lessonWithAttachments(1);

        try {
            $this->update($lesson, ['attachment_to_delete_ids' => $ids]);
            $this->fail('Invalid attachment_to_delete_ids were accepted');
        } catch (ValidationException|\TypeError) {
            $this->addToAssertionCount(1);
        }

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }
}
