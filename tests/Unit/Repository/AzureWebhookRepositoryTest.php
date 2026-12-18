<?php

namespace Repository;

use App\DTO\Repository\AzureBlobWebhookRepositoryDTO;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Tenant;
use App\Repositories\Implementation\AzureWebhookRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureWebhookRepositoryTest extends TestCase
{

    private AzureWebhookRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new AzureWebhookRepository();
    }

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    private function makeDto(
        \Illuminate\Database\Eloquent\Model $model,
        string  $column,
        ?string $blobPath,
        int     $modelId = 1,
    ): AzureBlobWebhookRepositoryDTO {
        return AzureBlobWebhookRepositoryDTO::fromArray([
            'model'        => $model,
            'model_column' => $column,
            'model_id'     => $modelId,
            'blob_path'    => $blobPath,
        ]);
    }

    #[Test]
    public function it_sets_the_target_column_to_the_given_blob_path(): void
    {
        $lesson = Lesson::factory()->create(['video_path' => null]);
        $url    = 'https://storage.blob.core.windows.net/container/lessons/1/video2024-01-01.mp4';

        $this->repository->updateAzureBlobPath(
            $this->makeDto($lesson, 'video_path', $url, $lesson->id)
        );

        $this->assertSame($url, $lesson->fresh()->video_path);
    }

    #[Test]
    public function it_persists_the_blob_path_to_the_database(): void
    {
        $lesson = Lesson::factory()->create(['video_path' => null]);
        $url    = 'https://storage.blob.core.windows.net/container/lessons/1/video2024-01-01.mp4';

        $this->repository->updateAzureBlobPath(
            $this->makeDto($lesson, 'video_path', $url, $lesson->id)
        );

        $this->assertDatabaseHas('lessons', [
            'id'         => $lesson->id,
            'video_path' => $url,
        ]);
    }

    #[Test]
    public function it_sets_blob_path_to_null_when_blob_is_deleted(): void
    {
        $url    = 'https://storage.blob.core.windows.net/container/lessons/1/video2024-01-01.mp4';
        $lesson = Lesson::factory()->create(['video_path' => $url]);

        $this->repository->updateAzureBlobPath(
            $this->makeDto($lesson, 'video_path', null, $lesson->id)
        );

        $this->assertNull($lesson->fresh()->video_path);
        $this->assertDatabaseHas('lessons', [
            'id'         => $lesson->id,
            'video_path' => null,
        ]);
    }

    #[Test]
    public function it_overwrites_an_existing_blob_path_with_a_new_one(): void
    {
        $oldUrl = 'https://storage.blob.core.windows.net/container/lessons/1/video2023-01-01.mp4';
        $newUrl = 'https://storage.blob.core.windows.net/container/lessons/1/video2024-01-01.mp4';
        $lesson = Lesson::factory()->create(['video_path' => $oldUrl]);

        $this->repository->updateAzureBlobPath(
            $this->makeDto($lesson, 'video_path', $newUrl, $lesson->id)
        );

        $this->assertSame($newUrl, $lesson->fresh()->video_path);
    }

    #[Test]
    public function it_updates_the_file_path_column_on_lesson_attachment(): void
    {
        $parent     = Lesson::factory()->create();
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => $parent->id,
            'file_path' => 'https://old.example.com/old.pdf',
        ]);
        $url = 'https://storage.blob.core.windows.net/container/lesson_attachments/1/doc2024-01-01.pdf';

        $this->repository->updateAzureBlobPath(
            $this->makeDto($attachment, 'file_path', $url, $attachment->id)
        );

        $this->assertSame($url, $attachment->fresh()->file_path);
    }

    #[Test]
    public function it_updates_the_logo_column_on_tenant(): void
    {
        $tenant = Tenant::factory()->create(['logo' => null]);
        $url    = 'https://storage.blob.core.windows.net/container/tenants/1/logo2024-01-01.png';

        $this->repository->updateAzureBlobPath(
            $this->makeDto($tenant, 'logo', $url, $tenant->id)
        );

        $this->assertSame($url, $tenant->fresh()->logo);
    }

    #[Test]
    public function it_does_not_modify_other_columns_on_update(): void
    {
        $lesson = Lesson::factory()->create([
            'name'       => 'Original Name',
            'video_path' => null,
        ]);

        $this->repository->updateAzureBlobPath(
            $this->makeDto($lesson, 'video_path', 'https://example.com/v.mp4', $lesson->id)
        );

        $this->assertSame('Original Name', $lesson->fresh()->name);
    }

    #[Test]
    public function it_returns_the_model_when_id_exists(): void
    {
        $lesson = Lesson::factory()->create();

        $result = $this->repository->getModelRegister(new Lesson(), $lesson->id);

        $this->assertNotNull($result);
        $this->assertInstanceOf(Lesson::class, $result);
        $this->assertSame($lesson->id, $result->id);
    }

    #[Test]
    public function it_returns_null_when_id_does_not_exist(): void
    {
        $result = $this->repository->getModelRegister(new Lesson(), 99999);

        $this->assertNull($result);
    }

    #[Test]
    public function it_returns_the_correct_model_for_given_id(): void
    {
        $first  = Lesson::factory()->create(['name' => 'First Lesson']);
        $second = Lesson::factory()->create(['name' => 'Second Lesson']);

        $result = $this->repository->getModelRegister(new Lesson(), $second->id);

        $this->assertSame($second->id,   $result->id);
        $this->assertSame('Second Lesson', $result->name);
    }

    #[Test]
    public function it_works_with_different_model_types(): void
    {
        $tenant = Tenant::factory()->create();

        $result = $this->repository->getModelRegister(new Tenant(), $tenant->id);

        $this->assertInstanceOf(Tenant::class, $result);
        $this->assertSame($tenant->id, $result->id);
    }

    #[Test]
    public function it_uses_the_model_instance_passed_as_argument_to_query(): void
    {
        $lesson = Lesson::factory()->create();
        $tenant = Tenant::factory()->create();

        $lessonResult = $this->repository->getModelRegister(new Lesson(), $lesson->id);
        $tenantResult = $this->repository->getModelRegister(new Tenant(), $tenant->id);

        $this->assertInstanceOf(Lesson::class, $lessonResult);
        $this->assertInstanceOf(Tenant::class, $tenantResult);
    }

    // -------------------------------------------------------------------------
    // createAttachment()
    // -------------------------------------------------------------------------

    #[Test]
    public function it_creates_a_lesson_attachment_with_name_and_file_path_derived_from_the_blob_path(): void
    {
        $lesson   = Lesson::factory()->create();
        $blobPath = 'https://storage.blob.core.windows.net/container/lessons/1/lesson_attachments/attachments_2024-01-01-10-00-00.pdf';

        $this->repository->createAttachment($lesson->id, $blobPath);

        $this->assertDatabaseHas('lesson_attachments', [
            'lesson_id' => $lesson->id,
            'name'      => basename($blobPath),
            'file_path' => $blobPath,
        ]);
    }

    #[Test]
    public function it_allows_multiple_attachments_for_the_same_lesson_with_different_blob_paths(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->createAttachment($lesson->id, 'https://storage.blob.core.windows.net/container/lessons/1/lesson_attachments/attachments_2024-01-01-10-00-00.pdf');
        $this->repository->createAttachment($lesson->id, 'https://storage.blob.core.windows.net/container/lessons/1/lesson_attachments/attachments_2024-01-01-10-00-011.pdf');

        $this->assertDatabaseCount('lesson_attachments', 2);
    }

    // -------------------------------------------------------------------------
    // deleteAttachment()
    // -------------------------------------------------------------------------

    #[Test]
    public function it_deletes_the_lesson_attachment_matching_lesson_id_and_file_path(): void
    {
        $lesson     = Lesson::factory()->create();
        $blobPath   = 'https://storage.blob.core.windows.net/container/lessons/1/lesson_attachments/attachments_2024-01-01-10-00-00.pdf';
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => $lesson->id,
            'file_path' => $blobPath,
        ]);

        $this->repository->deleteAttachment($lesson->id, $blobPath);

        $this->assertDatabaseMissing('lesson_attachments', ['id' => $attachment->id]);
    }

    #[Test]
    public function it_force_deletes_the_attachment_so_the_same_name_can_be_created_again(): void
    {
        $lesson   = Lesson::factory()->create();
        $blobPath = 'https://storage.blob.core.windows.net/container/lessons/1/lesson_attachments/same_name.pdf';

        $this->repository->createAttachment($lesson->id, $blobPath);
        $this->repository->deleteAttachment($lesson->id, $blobPath);

        $this->assertDatabaseMissing('lesson_attachments', ['lesson_id' => $lesson->id, 'file_path' => $blobPath]);
        $this->assertSame(0, LessonAttachment::withTrashed()->where('lesson_id', $lesson->id)->count());

        $this->repository->createAttachment($lesson->id, $blobPath);

        $this->assertDatabaseHas('lesson_attachments', ['lesson_id' => $lesson->id, 'file_path' => $blobPath]);
    }

    #[Test]
    public function it_does_not_delete_an_attachment_with_a_different_file_path(): void
    {
        $lesson     = Lesson::factory()->create();
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => $lesson->id,
            'file_path' => 'https://storage.blob.core.windows.net/container/lessons/1/lesson_attachments/kept.pdf',
        ]);

        $this->repository->deleteAttachment($lesson->id, 'https://storage.blob.core.windows.net/container/lessons/1/lesson_attachments/other.pdf');

        $this->assertDatabaseHas('lesson_attachments', ['id' => $attachment->id]);
    }

    #[Test]
    public function it_does_not_delete_an_attachment_belonging_to_a_different_lesson(): void
    {
        $otherLesson = Lesson::factory()->create();
        $blobPath    = 'https://storage.blob.core.windows.net/container/lessons/1/lesson_attachments/attachments_2024-01-01-10-00-00.pdf';
        $attachment  = LessonAttachment::factory()->create([
            'lesson_id' => $otherLesson->id,
            'file_path' => $blobPath,
        ]);

        $this->repository->deleteAttachment($otherLesson->id + 999, $blobPath);

        $this->assertDatabaseHas('lesson_attachments', ['id' => $attachment->id]);
    }
}
