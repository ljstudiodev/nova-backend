<?php

namespace Service;

use App\Actions\Implementation\AzureActions\AzureBlobGetSasUrlGeneratorAction;
use App\Actions\Implementation\AzureActions\AzureBlobSasCreateUrlGeneratorAction;
use App\DTO\Response\AzureBlobSasResponseDTO;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\AzureBlobOriginRequest;
use App\Enums\AzureBlobSignedPermissions;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Services\Implementation\Azure\AzureBlobSasGeneratorService;
use App\Validators\Azure\AzureSasGeneratorValidator;
use App\Validators\Azure\AzureSasOriginValidator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureSasGeneratorServiceTest extends TestCase
{
    private AzureBlobSasGeneratorService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure.name'      => 'testaccount',
            'filesystems.disks.azure.key'        => 'YWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYQ==',
            'filesystems.disks.azure.container'  => 'test-container',
            'filesystems.disks.azure_public.container' => 'test-container-public',
        ]);

        $this->service = new AzureBlobSasGeneratorService(new AzureSasGeneratorValidator(), new AzureSasOriginValidator());
    }

    private function uploadExtras(): array
    {
        return [
            'sas_permission' => AzureBlobSignedPermissions::CREATION->value . AzureBlobSignedPermissions::WRITE->value,
            'generator_action' => AzureBlobSasCreateUrlGeneratorAction::class,
        ];
    }

    private function readExtras(): array
    {
        return [
            'sas_permission' => AzureBlobSignedPermissions::READ->value,
            'generator_action' => AzureBlobGetSasUrlGeneratorAction::class,
        ];
    }

    private function deleteExtras(): array
    {
        return [
            'sas_permission' => AzureBlobSignedPermissions::DELETION->value,
            'generator_action' => AzureBlobGetSasUrlGeneratorAction::class,
        ];
    }

    #[Test]
    public function it_returns_dto_for_upload_video()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ]));

        $result = $this->service->validateBeforeUploadVideo($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_returns_correct_blob_path_structure_for_video()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ]));

        $result = $this->service->validateBeforeUploadVideo($dto);

        $this->assertStringContainsString('lessons', $result->blobPath);
        $this->assertStringContainsString('video', $result->blobPath);
        $this->assertStringContainsString((string) $lesson->id, $result->blobPath);
        $this->assertStringEndsWith('.mp4', $result->blobPath);
    }

    #[Test]
    public function it_returns_correct_upload_url_format_for_video()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ]));

        $result = $this->service->validateBeforeUploadVideo($dto);

        $this->assertStringStartsWith('https://testaccount.blob.core.windows.net', $result->responseUrl);
        $this->assertStringContainsString('/test-container/', $result->responseUrl);
        $this->assertStringNotContainsString('test-container-public', $result->responseUrl);
    }

    #[Test]
    public function it_returns_expires_at_as_carbon_instance_for_video()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ]));

        $result = $this->service->validateBeforeUploadVideo($dto);

        $this->assertInstanceOf(Carbon::class, $result->expiresAt);
        $this->assertTrue($result->expiresAt->isFuture());
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_video_mime()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'application/pdf',
            'extension'   => 'pdf',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeUploadVideo($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_video_extension_mismatch()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'pdf',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeUploadVideo($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_video_size_exceeding_limit()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1600000,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeUploadVideo($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_non_existent_origin_id_video()
    {
        $this->expectException(ValidationException::class);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 99999,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeUploadVideo($dto);
    }

    #[Test]
    public function it_returns_dto_for_upload_image_png()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $result = $this->service->validateBeforeUploadImage($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_returns_dto_for_upload_image_jpeg()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/jpeg',
            'extension'   => 'jpg',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $result = $this->service->validateBeforeUploadImage($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_returns_dto_for_upload_image_svg()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/svg+xml',
            'extension'   => 'svg',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $result = $this->service->validateBeforeUploadImage($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_returns_correct_blob_path_structure_for_image()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $result = $this->service->validateBeforeUploadImage($dto);

        $this->assertStringContainsString('lessons', $result->blobPath);
        $this->assertStringContainsString('thumbnail', $result->blobPath);
        $this->assertStringEndsWith('.png', $result->blobPath);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_image_mime()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $this->service->validateBeforeUploadImage($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_image_extension_mismatch()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'jpg',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $this->service->validateBeforeUploadImage($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_image_size_exceeding_limit()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 99999,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $this->service->validateBeforeUploadImage($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_non_existent_origin_id_image()
    {
        $this->expectException(ValidationException::class);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 99999,
            'input_alias' => 'thumbnail',
        ]));

        $this->service->validateBeforeUploadImage($dto);
    }

    // -------------------------------------------------------------------------
    // ATTACHMENT
    // -------------------------------------------------------------------------

    #[Test]
    public function it_returns_collection_for_upload_attachment_pdf()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/pdf',
            'extension'       => 'pdf',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $result = $this->service->validateBeforeUploadAttachment($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result->first());
    }

    #[Test]
    public function it_returns_collection_for_upload_attachment_zip()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/zip',
            'extension'       => 'zip',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $result = $this->service->validateBeforeUploadAttachment($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
    }

    #[Test]
    public function it_returns_correct_quantity_of_tokens_for_attachment()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 5,
            'mime'            => 'application/pdf',
            'extension'       => 'pdf',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $result = $this->service->validateBeforeUploadAttachment($dto);

        $this->assertCount(5, $result);
        $result->each(fn ($item) => $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $item));
    }

    #[Test]
    public function it_returns_correct_blob_path_structure_for_attachment()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/pdf',
            'extension'       => 'pdf',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $result = $this->service->validateBeforeUploadAttachment($dto);

        $this->assertStringContainsString('lesson_attachments', $result->first()->blobPath);
        $this->assertStringContainsString('attachments', $result->first()->blobPath);
        $this->assertStringEndsWith('.pdf', $result->first()->blobPath);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_attachment_mime()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'video/mp4',
            'extension'       => 'mp4',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $this->service->validateBeforeUploadAttachment($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_attachment_extension_mismatch()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/pdf',
            'extension'       => 'zip',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $this->service->validateBeforeUploadAttachment($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_attachment_size_exceeding_limit()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/pdf',
            'extension'       => 'pdf',
            'size'            => 99999,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $this->service->validateBeforeUploadAttachment($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_non_existent_origin_id_attachment()
    {
        $this->expectException(ValidationException::class);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/pdf',
            'extension'       => 'pdf',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => 99999,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $this->service->validateBeforeUploadAttachment($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_image_extension_not_in_allowed_list()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'mp4', // mp4 não está na lista de extensões permitidas para image
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $this->service->validateBeforeUploadImage($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_video_extension_not_in_allowed_list()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'png', // png não está na lista de extensões permitidas para video
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeUploadVideo($dto);
    }

    #[Test]
    public function it_throws_validation_exception_for_attachment_extension_not_in_allowed_list()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/pdf',
            'extension'       => 'mp4', // mp4 não está na lista de extensões permitidas para attachment
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $this->service->validateBeforeUploadAttachment($dto);
    }

    // -------------------------------------------------------------------------
    // MULTI-ORIGIN
    // -------------------------------------------------------------------------

    #[Test]
    public function it_accepts_entity_as_origin_for_image()
    {
        $entity = Entity::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::ENTITY->value,
            'origin_id'   => $entity->id,
            'input_alias' => 'logo',
        ]));

        $result = $this->service->validateBeforeUploadImage($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
        $this->assertStringContainsString('entities', $result->blobPath);
    }

    // -------------------------------------------------------------------------
    // ORIGIN NOT ALLOWED FOR ACTION (válido no enum, mas fora do subset da ação)
    // -------------------------------------------------------------------------

    #[Test]
    public function it_throws_validation_exception_when_origin_is_not_allowed_for_video()
    {
        $this->expectException(ValidationException::class);

        $entity = Entity::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::ENTITY->value, // válido no enum, mas video só aceita lessons
            'origin_id'   => $entity->id,
            'input_alias' => 'logo',
        ]));

        $this->service->validateBeforeUploadVideo($dto);
    }

    #[Test]
    public function it_throws_validation_exception_when_origin_is_not_allowed_for_image()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value, // válido no enum, mas image não aceita lesson_attachments
            'origin_id'   => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        $this->service->validateBeforeUploadImage($dto);
    }

    #[Test]
    public function it_throws_validation_exception_when_origin_is_not_allowed_for_attachment()
    {
        $this->expectException(ValidationException::class);

        $entity = Entity::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/pdf',
            'extension'       => 'pdf',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::ENTITY->value, // válido no enum, mas attachment só aceita lessons
            'origin_id'       => $entity->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $this->service->validateBeforeUploadAttachment($dto);
    }

    // -------------------------------------------------------------------------
    // CONTAINER PÚBLICO x PRIVADO
    // -------------------------------------------------------------------------

    #[Test]
    public function it_uploads_images_to_the_public_container()
    {
        $entity = Entity::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::ENTITY->value,
            'origin_id'   => $entity->id,
            'input_alias' => 'logo',
        ]));

        $result = $this->service->validateBeforeUploadImage($dto);

        $this->assertStringContainsString('/test-container-public/', $result->responseUrl);
    }

    #[Test]
    public function it_uploads_non_image_files_to_the_private_container()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'quantity'        => 1,
            'mime'            => 'application/pdf',
            'extension'       => 'pdf',
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => 'attachments',
        ]));

        $result = $this->service->validateBeforeUploadAttachment($dto);

        $this->assertStringContainsString('/test-container/', $result->first()->responseUrl);
        $this->assertStringNotContainsString('test-container-public', $result->first()->responseUrl);
    }

    #[Test]
    public function it_reads_from_the_private_container_when_the_stored_url_points_to_it()
    {
        $lesson = Lesson::factory()->create();
        $lesson->update([
            'video_path' => "/blobServices/default/containers/test-container/blobs/lessons/{$lesson->id}/video_2026-01-01-10-00-00.mp4",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'input_alias' => 'video',
        ]));

        $result = $this->service->validateBeforeReadBlob($dto);

        $this->assertStringContainsString('/test-container/lessons/', $result->responseUrl);
        $this->assertStringNotContainsString('test-container-public', $result->responseUrl);
    }

    #[Test]
    public function it_returns_a_sas_url_for_read_on_the_private_container()
    {
        $lesson = Lesson::factory()->create();
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => $lesson->id,
            'file_path' => '/blobServices/default/containers/test-container/blobs/lessons/1/lesson_attachments/attachments_2026-01-01-10-00-00.pdf',
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id' => $attachment->id,
            'input_alias' => 'attachments',
        ]));

        $result = $this->service->validateBeforeReadBlob($dto);

        $this->assertStringContainsString('/test-container/', $result->responseUrl);
        $this->assertStringContainsString('?', $result->responseUrl);
        $this->assertStringContainsString('sig=', $result->responseUrl);
        $this->assertNotEmpty($result->sasToken);
        $this->assertInstanceOf(Carbon::class, $result->expiresAt);
        $this->assertTrue($result->expiresAt->isFuture());
    }

    #[Test]
    public function it_keeps_the_sas_for_delete_on_the_public_container()
    {
        $entity = Entity::factory()->create();
        $entity->update([
            'logo' => "/blobServices/default/containers/test-container-public/blobs/entities/{$entity->id}/logo_2026-01-01-10-00-00.png",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin' => AzureBlobOriginRequest::ENTITY->value,
            'origin_id' => $entity->id,
            'input_alias' => 'logo',
        ]));

        $result = $this->service->validateBeforeDeleteBlob($dto);

        $this->assertStringContainsString('/test-container-public/entities/', $result->responseUrl);
        $this->assertStringContainsString('sig=', $result->responseUrl);
        $this->assertNotEmpty($result->sasToken);
        $this->assertInstanceOf(Carbon::class, $result->expiresAt);
        $this->assertTrue($result->expiresAt->isFuture());
    }

    #[Test]
    public function it_keeps_the_sas_for_delete_on_the_private_container()
    {
        $entity = Entity::factory()->create();
        $entity->update([
            'logo' => "/blobServices/default/containers/test-container/blobs/entities/{$entity->id}/logo_2026-01-01-10-00-00.png",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin' => AzureBlobOriginRequest::ENTITY->value,
            'origin_id' => $entity->id,
            'input_alias' => 'logo',
        ]));

        $result = $this->service->validateBeforeDeleteBlob($dto);

        $this->assertStringContainsString('sig=', $result->responseUrl);
        $this->assertNotEmpty($result->sasToken);
        $this->assertInstanceOf(Carbon::class, $result->expiresAt);
    }

    #[Test]
    public function it_throws_model_not_found_when_the_stored_url_has_an_unknown_container()
    {
        $this->expectException(ModelNotFoundException::class);

        $lesson = Lesson::factory()->create();
        $lesson->update([
            'video_path' => "/blobServices/default/containers/other-container/blobs/lessons/{$lesson->id}/video_2026-01-01-10-00-00.mp4",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeReadBlob($dto);
    }

    #[Test]
    public function it_throws_model_not_found_when_nothing_is_stored_for_read()
    {
        $this->expectException(ModelNotFoundException::class);

        $lesson = Lesson::factory()->create(['video_path' => null]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeReadBlob($dto);
    }

    // -------------------------------------------------------------------------
    // READ
    // -------------------------------------------------------------------------

    #[Test]
    public function it_returns_response_dto_for_read_blob()
    {
        $lesson = Lesson::factory()->create([
            'video_path' => '/blobServices/default/containers/test-container/blobs/lessons/1/video_2026-01-01-10-00-00.mp4',
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'input_alias' => 'video',
        ]));

        $result = $this->service->validateBeforeReadBlob($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_resolves_the_real_stored_blob_path_for_read()
    {
        $lesson = Lesson::factory()->create();
        $lesson->update([
            'video_path' => "/blobServices/default/containers/test-container/blobs/lessons/{$lesson->id}/video_2026-01-01-10-00-00.mp4",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'input_alias' => 'video',
        ]));

        $result = $this->service->validateBeforeReadBlob($dto);

        $this->assertSame("lessons/{$lesson->id}/video_2026-01-01-10-00-00.mp4", $result->blobPath);
    }

    #[Test]
    public function it_throws_validation_exception_for_non_existent_origin_id_read()
    {
        $this->expectException(ValidationException::class);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => 99999,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeReadBlob($dto);
    }

    #[Test]
    public function it_rejects_read_for_image_origins()
    {
        foreach ([
            [AzureBlobOriginRequest::ENTITY, 'logo'],
            [AzureBlobOriginRequest::NEWSLETTER, 'media'],
        ] as [$origin, $alias]) {
            $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
                'origin' => $origin->value,
                'origin_id' => 1,
                'input_alias' => $alias,
            ]));

            try {
                $this->service->validateBeforeReadBlob($dto);
                $this->fail("Read should be rejected for origin {$origin->value}.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('origin', $e->errors());
            }
        }
    }

    #[Test]
    public function it_rejects_read_for_lesson_thumbnail()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'input_alias' => 'thumbnail',
        ]));

        try {
            $this->service->validateBeforeReadBlob($dto);
            $this->fail('Read of a lesson thumbnail should be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('input_alias', $e->errors());
        }
    }

    #[Test]
    public function it_rejects_read_for_lesson_with_attachments_alias()
    {
        $lesson = Lesson::factory()->create();

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'input_alias' => 'attachments',
        ]));

        $this->expectException(ValidationException::class);

        $this->service->validateBeforeReadBlob($dto);
    }

    #[Test]
    public function it_rejects_read_for_lesson_attachment_with_video_alias()
    {
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => Lesson::factory()->create()->id,
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id' => $attachment->id,
            'input_alias' => 'video',
        ]));

        $this->expectException(ValidationException::class);

        $this->service->validateBeforeReadBlob($dto);
    }

    #[Test]
    public function it_returns_a_sas_url_for_read_of_a_lesson_video_on_the_private_container()
    {
        $lesson = Lesson::factory()->create();
        $lesson->update([
            'video_path' => "/blobServices/default/containers/test-container/blobs/lessons/{$lesson->id}/video_2026-01-01-10-00-00.mp4",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'input_alias' => 'video',
        ]));

        $result = $this->service->validateBeforeReadBlob($dto);

        $this->assertSame("lessons/{$lesson->id}/video_2026-01-01-10-00-00.mp4", $result->blobPath);
        $this->assertStringContainsString('/test-container/lessons/', $result->responseUrl);
        $this->assertStringContainsString('sig=', $result->responseUrl);
        $this->assertNotEmpty($result->sasToken);
        $this->assertTrue($result->expiresAt->isFuture());
    }

    // -------------------------------------------------------------------------
    // DELETE
    // -------------------------------------------------------------------------

    #[Test]
    public function it_returns_response_dto_for_delete_blob()
    {
        $entity = Entity::factory()->create([
            'logo' => '/blobServices/default/containers/test-container/blobs/entities/1/logo_2026-01-01-10-00-00.png',
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin' => AzureBlobOriginRequest::ENTITY->value,
            'origin_id' => $entity->id,
            'input_alias' => 'logo',
        ]));

        $result = $this->service->validateBeforeDeleteBlob($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_resolves_the_real_stored_blob_path_for_delete()
    {
        $entity = Entity::factory()->create();
        $entity->update([
            'logo' => "/blobServices/default/containers/test-container/blobs/entities/{$entity->id}/logo_2026-01-01-10-00-00.png",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin' => AzureBlobOriginRequest::ENTITY->value,
            'origin_id' => $entity->id,
            'input_alias' => 'logo',
        ]));

        $result = $this->service->validateBeforeDeleteBlob($dto);

        $this->assertSame("entities/{$entity->id}/logo_2026-01-01-10-00-00.png", $result->blobPath);
    }

    #[Test]
    public function it_throws_validation_exception_for_non_existent_origin_id_delete()
    {
        $this->expectException(ValidationException::class);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin' => AzureBlobOriginRequest::ENTITY->value,
            'origin_id' => 99999,
            'input_alias' => 'logo',
        ]));

        $this->service->validateBeforeDeleteBlob($dto);
    }

    // -------------------------------------------------------------------------
    // ORIGIN_CHILDREN PARA LESSON_ATTACHMENTS (read/delete)
    // -------------------------------------------------------------------------

    #[Test]
    public function it_accepts_origin_children_for_lesson_attachments_on_read()
    {
        $lesson = Lesson::factory()->create();
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => $lesson->id,
            'file_path' => "/blobServices/default/containers/test-container/blobs/lessons/{$lesson->id}/lesson_attachments/attachments_2026-01-01-10-00-00.pdf",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id' => $attachment->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias' => 'attachments',
        ]));

        $result = $this->service->validateBeforeReadBlob($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_accepts_missing_origin_children_for_lesson_attachments_on_read()
    {
        $lesson = Lesson::factory()->create();
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => $lesson->id,
            'file_path' => "/blobServices/default/containers/test-container/blobs/lessons/{$lesson->id}/lesson_attachments/attachments_2026-01-01-10-00-00.pdf",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id' => $attachment->id,
            'input_alias' => 'attachments',
        ]));

        $result = $this->service->validateBeforeReadBlob($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_throws_validation_exception_when_origin_children_present_but_origin_is_not_lesson_attachments_on_read()
    {
        $this->expectException(ValidationException::class);

        $lesson = Lesson::factory()->create([
            'video_path' => '/blobServices/default/containers/test-container/blobs/lessons/1/logo_2026-01-01-10-00-00.png',
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON->value,
            'origin_id' => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias' => 'video',
        ]));

        $this->service->validateBeforeReadBlob($dto);
    }

    #[Test]
    public function it_accepts_origin_children_for_lesson_attachments_on_delete()
    {
        $lesson = Lesson::factory()->create();
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => $lesson->id,
            'file_path' => "/blobServices/default/containers/test-container/blobs/lessons/{$lesson->id}/lesson_attachments/attachments_2026-01-01-10-00-00.pdf",
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id' => $attachment->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias' => 'attachments',
        ]));

        $result = $this->service->validateBeforeDeleteBlob($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
    }

    #[Test]
    public function it_throws_validation_exception_when_origin_children_present_but_origin_is_not_lesson_attachments_on_delete()
    {
        $this->expectException(ValidationException::class);

        $entity = Entity::factory()->create([
            'logo' => '/blobServices/default/containers/test-container/blobs/entities/1/logo_2026-01-01-10-00-00.png',
        ]);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin' => AzureBlobOriginRequest::ENTITY->value,
            'origin_id' => $entity->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias' => 'logo',
        ]));

        $this->service->validateBeforeDeleteBlob($dto);
    }
}
