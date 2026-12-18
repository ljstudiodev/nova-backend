<?php

namespace Service;

use App\DTO\Repository\AzureBlobWebhookRepositoryDTO;
use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobEventType;
use App\Enums\AzureBlobOriginRequest;
use App\Models\Lesson;
use App\Repositories\Contracts\AzureBlobWebhookRepositoryInterface;
use App\Services\Implementation\Azure\AzureBlobWebhookService;
use App\Validators\Azure\AzureBlobEventTypeValidator;
use App\Validators\Azure\AzureBlobWebhookDataValidator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobWebhookServiceTest extends TestCase
{
    private AzureBlobWebhookRepositoryInterface $repository;
    private AzureBlobWebhookService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(AzureBlobWebhookRepositoryInterface::class);
        $this->service    = new AzureBlobWebhookService(
            $this->repository,
            new AzureBlobWebhookDataValidator(),
            new AzureBlobEventTypeValidator()
        );
    }

    private function makeDto(
        string  $eventType       = 'Microsoft.Storage.BlobCreated',
        string  $origin          = 'lessons',
        int     $origin_id       = 1,
        ?string $origin_children = null,
        string  $input_alias     = 'video',
        string  $contentType     = 'video/mp4',
        ?int    $contentLength   = 204800,
        ?string $subject         = null,
    ): AzureBlobWebhookServiceDTO {
        return new AzureBlobWebhookServiceDTO(
            eventType:       $eventType,
            subject:         $subject ?? "https://storage.blob.core.windows.net/container/{$origin}/{$origin_id}/video.mp4",
            contentType:     $contentType,
            contentLength:   $contentLength,
            origin:          $origin,
            origin_id:       $origin_id,
            origin_children: $origin_children,
            input_alias:     $input_alias
        );
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_event_type(): void
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();
        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(eventType: 'InvalidEvent', origin_id: $lesson->id)
        );
    }

    #[Test]
    public function it_throws_validation_exception_for_empty_event_type(): void
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();
        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(eventType: '', origin_id: $lesson->id)
        );
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_content_type(): void
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();
        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(contentType: 'text/plain', origin_id: $lesson->id)
        );
    }

    // -------------------------------------------------------------------------
    // Validator — content-length (second pass, BlobCreated rules)
    // -------------------------------------------------------------------------

    #[Test]
    public function it_throws_validation_exception_for_content_length_exceeding_limit(): void
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();
        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(contentLength: 1610612737, origin_id: $lesson->id)
        );
    }

    #[Test]
    public function it_throws_validation_exception_for_origin_not_in_enum(): void
    {
        $this->expectException(ValidationException::class);

        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(origin: 'invalid_origin')
        );
    }

    #[Test]
    public function it_throws_validation_exception_for_input_alias_not_in_enum_on_blob_deleted(): void
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();
        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(
                eventType:   AzureBlobEventType::BLOB_DELETED->value,
                origin_id:   $lesson->id,
                input_alias: 'not_a_column',
            )
        );
    }

    // -------------------------------------------------------------------------
    // Validator — origin_id (exists rule, only for BlobCreated)
    // -------------------------------------------------------------------------

    #[Test]
    public function it_throws_validation_exception_for_non_existent_origin_id_on_blob_created(): void
    {
        $this->expectException(ValidationException::class);

        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(
                eventType:  AzureBlobEventType::BLOB_CREATED->value,
                origin_id:  99999,
            )
        );
    }

    // -------------------------------------------------------------------------
    // handler() — BlobCreated happy path
    // -------------------------------------------------------------------------

    #[Test]
    public function it_calls_get_model_register_with_correct_model_instance_and_id(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository
            ->shouldReceive('getModelRegister')
            ->once()
            ->withArgs(fn ($model, $id) => $model instanceof Lesson && $id === $lesson->id)
            ->andReturn($lesson);

        $this->repository->shouldReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(
                origin:    AzureBlobOriginRequest::LESSON->value,
                origin_id: $lesson->id,
            )
        );
    }

    #[Test]
    public function it_calls_update_azure_blob_path_once_for_blob_created(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->shouldReceive('getModelRegister')->andReturn($lesson);
        $this->repository->shouldReceive('updateAzureBlobPath')->once();

        $this->service->handler(
            $this->makeDto(
                eventType:   AzureBlobEventType::BLOB_CREATED->value,
                origin:      AzureBlobOriginRequest::LESSON->value,
                origin_id:   $lesson->id,
                input_alias: AzureBlobDatabaseColumnAliases::VIDEO->value,
            )
        );
    }

    #[Test]
    public function it_sets_blob_path_to_subject_on_blob_created(): void
    {
        $lesson  = Lesson::factory()->create();
        $subject = "https://storage.blob.core.windows.net/container/lessons/{$lesson->id}/video.mp4";

        $this->repository->shouldReceive('getModelRegister')->andReturn($lesson);
        $this->repository
            ->shouldReceive('updateAzureBlobPath')
            ->once()
            ->withArgs(fn (AzureBlobWebhookRepositoryDTO $r) => $r->blob_path === $subject);

        $this->service->handler(
            $this->makeDto(
                eventType:   AzureBlobEventType::BLOB_CREATED->value,
                origin:      AzureBlobOriginRequest::LESSON->value,
                origin_id:   $lesson->id,
                input_alias: AzureBlobDatabaseColumnAliases::VIDEO->value,
                subject:     $subject,
            )
        );
    }

    #[Test]
    public function it_passes_origin_id_as_model_id_in_repository_dto(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->shouldReceive('getModelRegister')->andReturn($lesson);
        $this->repository
            ->shouldReceive('updateAzureBlobPath')
            ->once()
            ->withArgs(fn (AzureBlobWebhookRepositoryDTO $r) => $r->model_id === $lesson->id);

        $this->service->handler(
            $this->makeDto(
                origin:    AzureBlobOriginRequest::LESSON->value,
                origin_id: $lesson->id,
            )
        );
    }

    // -------------------------------------------------------------------------
    // handler() — alias → column mapping
    // -------------------------------------------------------------------------

    #[Test]
    public function it_maps_video_alias_to_video_path_column(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->shouldReceive('getModelRegister')->andReturn($lesson);
        $this->repository
            ->shouldReceive('updateAzureBlobPath')
            ->once()
            ->withArgs(fn (AzureBlobWebhookRepositoryDTO $r) => $r->model_column === 'video_path');

        $this->service->handler(
            $this->makeDto(
                origin:      AzureBlobOriginRequest::LESSON->value,
                origin_id:   $lesson->id,
                input_alias: AzureBlobDatabaseColumnAliases::VIDEO->value,
            )
        );
    }

    #[Test]
    public function it_maps_thumbnail_alias_to_thumbnail_path_column(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->shouldReceive('getModelRegister')->andReturn($lesson);
        $this->repository
            ->shouldReceive('updateAzureBlobPath')
            ->once()
            ->withArgs(fn (AzureBlobWebhookRepositoryDTO $r) => $r->model_column === 'thumbnail_path');

        $this->service->handler(
            $this->makeDto(
                origin:      AzureBlobOriginRequest::LESSON->value,
                origin_id:   $lesson->id,
                input_alias: AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
            )
        );
    }

    // -------------------------------------------------------------------------
    // handler() — attachment relation (origin_children) branch
    // -------------------------------------------------------------------------

    #[Test]
    public function it_creates_an_attachment_on_blob_created_when_origin_children_is_a_relation(): void
    {
        $lesson  = Lesson::factory()->create();
        $subject = "https://storage.blob.core.windows.net/container/lessons/{$lesson->id}/lesson_attachments/attachments_2024-01-01-10-00-00.pdf";

        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');
        $this->repository
            ->shouldReceive('createAttachment')
            ->once()
            ->withArgs(fn (int $lessonId, string $blobPath) => $lessonId === $lesson->id && $blobPath === $subject);

        $this->service->handler(
            $this->makeDto(
                eventType:       AzureBlobEventType::BLOB_CREATED->value,
                origin:          AzureBlobOriginRequest::LESSON->value,
                origin_id:       $lesson->id,
                origin_children: AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
                input_alias:     AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
                contentType:     'application/pdf',
                subject:         $subject,
            )
        );
    }

    #[Test]
    public function it_deletes_the_attachment_on_blob_deleted_when_origin_children_is_a_relation(): void
    {
        $lesson  = Lesson::factory()->create();
        $subject = "https://storage.blob.core.windows.net/container/lessons/{$lesson->id}/lesson_attachments/attachments_2024-01-01-10-00-00.pdf";

        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');
        $this->repository
            ->shouldReceive('deleteAttachment')
            ->once()
            ->withArgs(fn (int $lessonId, string $blobPath) => $lessonId === $lesson->id && $blobPath === $subject);

        $this->service->handler(
            $this->makeDto(
                eventType:       AzureBlobEventType::BLOB_DELETED->value,
                origin:          AzureBlobOriginRequest::LESSON->value,
                origin_id:       $lesson->id,
                origin_children: AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
                input_alias:     AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
                contentType:     'application/pdf',
                subject:         $subject,
            )
        );
    }

    // -------------------------------------------------------------------------
    // handler() — BlobDeleted happy path
    // -------------------------------------------------------------------------

    #[Test]
    public function it_calls_update_azure_blob_path_once_for_blob_deleted_when_model_exists(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->shouldReceive('getModelRegister')->andReturn($lesson);
        $this->repository->shouldReceive('updateAzureBlobPath')->once();

        $this->service->handler(
            $this->makeDto(
                eventType:   AzureBlobEventType::BLOB_DELETED->value,
                origin:      AzureBlobOriginRequest::LESSON->value,
                origin_id:   $lesson->id,
                input_alias: AzureBlobDatabaseColumnAliases::VIDEO->value,
            )
        );
    }

    #[Test]
    public function it_sets_blob_path_to_null_on_blob_deleted(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->shouldReceive('getModelRegister')->andReturn($lesson);
        $this->repository
            ->shouldReceive('updateAzureBlobPath')
            ->once()
            ->withArgs(fn (AzureBlobWebhookRepositoryDTO $r) => $r->blob_path === null);

        $this->service->handler(
            $this->makeDto(
                eventType:   AzureBlobEventType::BLOB_DELETED->value,
                origin:      AzureBlobOriginRequest::LESSON->value,
                origin_id:   $lesson->id,
                input_alias: AzureBlobDatabaseColumnAliases::VIDEO->value,
            )
        );
    }

    #[Test]
    public function it_handles_blob_deleted_without_content_length(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->shouldReceive('getModelRegister')->andReturn($lesson);
        $this->repository->shouldReceive('updateAzureBlobPath')->once();

        $this->service->handler(
            $this->makeDto(
                eventType:     AzureBlobEventType::BLOB_DELETED->value,
                origin:        AzureBlobOriginRequest::LESSON->value,
                origin_id:     $lesson->id,
                input_alias:   AzureBlobDatabaseColumnAliases::VIDEO->value,
                contentLength: null,
            )
        );
    }

    #[Test]
    public function it_throws_validation_exception_for_blob_created_without_content_length(): void
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();
        $this->repository->shouldNotReceive('getModelRegister');
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(origin_id: $lesson->id, contentLength: null)
        );
    }

    // -------------------------------------------------------------------------
    // handler() — BlobDeleted early return when model not found
    // -------------------------------------------------------------------------

    #[Test]
    public function it_does_not_call_update_blob_path_for_blob_deleted_when_model_not_found(): void
    {
        $lesson = Lesson::factory()->create();

        $this->repository->shouldReceive('getModelRegister')->andReturn(null);
        $this->repository->shouldNotReceive('updateAzureBlobPath');

        $this->service->handler(
            $this->makeDto(
                eventType:   AzureBlobEventType::BLOB_DELETED->value,
                origin:      AzureBlobOriginRequest::LESSON->value,
                origin_id:   $lesson->id,
                input_alias: AzureBlobDatabaseColumnAliases::VIDEO->value,
            )
        );
    }
}
