<?php

namespace Controller;

use App\DTO\Response\AzureBlobSasResponseDTO;
use App\Enums\AllowedExtensionTypes;
use App\Enums\AllowedMimeTypes;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobOriginRequest;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Newsletter;
use App\Models\Node;
use App\Models\User;
use App\Services\Contracts\Azure\AzureBlobSasGeneratorServiceInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureSasGeneratorControllerTest extends TestCase
{
    private function makeLessonInstructedBy(?User $instructor = null): Lesson
    {
        $course = Course::factory()->create([
            'instructor_id' => $instructor?->id ?? User::factory(),
        ]);
        $node = Node::factory()->create(['course_id' => $course->id]);

        return Lesson::factory()->create(['node_id' => $node->id]);
    }

    private function postRead(User $user, array $payload)
    {
        return $this->actingAs($user)->postJson('/api/azure-sas-validator/read', $payload, [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);
    }

    private function mockReadService(bool $shouldBeCalled, ?AzureBlobOriginRequest $origin = null, int $originId = 0, ?AzureBlobDatabaseColumnAliases $alias = null): void
    {
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);

        if ($shouldBeCalled) {
            $service->shouldReceive('validateBeforeReadBlob')
                ->once()
                ->andReturn($this->makeReadOrDeleteSasResponse($origin, $originId, $alias));
        } else {
            $service->shouldNotReceive('validateBeforeReadBlob');
        }

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);
    }

    private function makeSasResponse(
        AzureBlobOriginRequest $origin,
        int $origin_id,
        AzureBlobDatabaseColumnAliases $input_alias,
        AllowedExtensionTypes $extension,
        int $quantity = null,
    ): Collection|AzureBlobSasResponseDTO {
        if ($quantity){
            $collection = collect();
            for ($i = 0; $i < $quantity; $i++) {
                $collection->push(AzureBlobSasResponseDTO::fromArray([
                    'responseUrl' => "https://novastorageacc.blob.core.windows.net/nova/{$origin->value}/{$origin_id}/{$input_alias->value}_{$i}.{$extension->value}?sas=token",
                    'blobPath'  => "{$origin->value}/{$origin_id}/{$input_alias->value}_{$i}.{$extension->value}",
                    'sasToken'  => 'sas=token',
                    'expiresAt' => Carbon::now()->addHour(),
                ]));
            }
            return $collection;
        } else {
            return AzureBlobSasResponseDTO::fromArray([
                'responseUrl' => "https://novastorageacc.blob.core.windows.net/nova/{$origin->value}/{$origin_id}/{$input_alias->value}.{$extension->value}?sas=token",
                'blobPath'  => "{$origin->value}/{$origin_id}/{$input_alias->value}.{$extension->value}",
                'sasToken'  => 'sas=token',
                'expiresAt' => Carbon::now()->addHour(),
            ]);
        }
    }

    private function makeReadOrDeleteSasResponse(AzureBlobOriginRequest $origin, int $origin_id, AzureBlobDatabaseColumnAliases $input_alias): AzureBlobSasResponseDTO
    {
        return AzureBlobSasResponseDTO::fromArray([
            'responseUrl' => "https://novastorageacc.blob.core.windows.net/nova/{$origin->value}/{$origin_id}/{$input_alias->value}.jpg?sas=token",
            'blobPath'  => "{$origin->value}/{$origin_id}/{$input_alias->value}.jpg",
            'sasToken'  => 'sas=token',
            'expiresAt' => Carbon::now()->addHour(),
        ]);
    }

    #[Test]
    public function it_returns_correct_structure_for_upload_video()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadVideo')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::VIDEO,
                AllowedExtensionTypes::MP4
            ));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'responseUrl', 'blobPath', 'expiresAt'
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsString($json['responseUrl']);
        $this->assertIsString($json['blobPath']);
        $this->assertIsString($json['expiresAt']);
    }

    #[Test]
    public function it_fails_upload_video_with_size_exceeding_limit()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1600000, // acima de 1572864 (1.5 GB em KB)
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_video_with_missing_required_fields()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        // Apenas mime para body não-vazio, demais campos obrigatórios ausentes
        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/video', [
            'mime' => AllowedMimeTypes::MP4->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_returns_correct_structure_for_upload_image()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadImage')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::THUMBNAIL,
                AllowedExtensionTypes::PNG
            ));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::PNG->value,
            'extension'   => AllowedExtensionTypes::PNG->value,
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => ['responseUrl', 'blobPath', 'expiresAt']
        ]);
    }

    #[Test]
    public function it_returns_correct_structure_for_upload_jpeg_image()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadImage')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::THUMBNAIL,
                AllowedExtensionTypes::JPG
            ));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::JPEG->value,
            'extension'   => AllowedExtensionTypes::JPG->value,
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_upload_image_with_size_exceeding_limit()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::PNG->value,
            'extension'   => AllowedExtensionTypes::PNG->value,
            'size'        => 9999, // acima de 2048 KB
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_image_with_missing_required_fields()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        // Apenas mime para body não-vazio, demais campos obrigatórios ausentes
        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/image', [
            'mime' => AllowedMimeTypes::PNG->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_returns_correct_structure_for_upload_attachment_pdf()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadAttachment')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON_ATTACHMENTS,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::ATTACHMENTS,
                AllowedExtensionTypes::PDF,
                1,
            ));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'            => AllowedMimeTypes::PDF->value,
            'extension'       => AllowedExtensionTypes::PDF->value,
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'        => 1,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => ['responseUrl', 'blobPath', 'expiresAt']
            ]
        ]);
    }

    #[Test]
    public function it_returns_correct_structure_for_upload_attachment_zip()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadAttachment')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON_ATTACHMENTS,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::ATTACHMENTS,
                AllowedExtensionTypes::ZIP,
                1,
            ));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'            => AllowedMimeTypes::ZIP->value,
            'extension'       => AllowedExtensionTypes::ZIP->value,
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'        => 1,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_returns_multiple_tokens_for_upload_attachment()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadAttachment')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON_ATTACHMENTS,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::ATTACHMENTS,
                AllowedExtensionTypes::PDF,
                5
            ));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'            => AllowedMimeTypes::PDF->value,
            'extension'       => AllowedExtensionTypes::PDF->value,
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'        => 5,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $this->assertCount(5, $response->json()['data']);
    }

    #[Test]
    public function it_fails_upload_attachment_with_quantity_exceeding_limit()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadAttachment');

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'        => AllowedMimeTypes::PDF->value,
            'extension'   => AllowedExtensionTypes::PDF->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'    => 11, // max é 10
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_attachment_with_size_exceeding_limit()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadAttachment');

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'        => AllowedMimeTypes::PDF->value,
            'extension'   => AllowedExtensionTypes::PDF->value,
            'size'        => 9999, // acima de 2048 KB
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'    => 1,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_attachment_with_missing_required_fields()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadAttachment');

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime' => AllowedMimeTypes::PDF->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    // ══════════════════════════════════════════════════════
    // Role access — 403 para roles não autorizadas
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_fails_video_upload_for_unauthorized_role()
    {
        $user    = $this->authenticatedUser(RoleNames::STUDENT->value);
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_fails_image_upload_for_unauthorized_role()
    {
        $user    = $this->authenticatedUser(RoleNames::STUDENT->value);
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::PNG->value,
            'extension'   => AllowedExtensionTypes::PNG->value,
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_fails_attachment_upload_for_unauthorized_role()
    {
        $user    = $this->authenticatedUser(RoleNames::STUDENT->value);
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadAttachment');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'        => AllowedMimeTypes::PDF->value,
            'extension'   => AllowedExtensionTypes::PDF->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'    => 1,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(403);
    }

    // ══════════════════════════════════════════════════════
    // Ownership (Trainer) — AzureBlobPolicy::uploadToAzure via instructor_id
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_allows_video_upload_for_trainer_who_instructs_the_lesson()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy($trainer);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadVideo')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::VIDEO,
                AllowedExtensionTypes::MP4
            ));
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_video_upload_for_trainer_who_does_not_instruct_the_lesson()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy(null);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_allows_image_upload_for_trainer_who_instructs_the_lesson()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy($trainer);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadImage')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::THUMBNAIL,
                AllowedExtensionTypes::PNG
            ));
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::PNG->value,
            'extension'   => AllowedExtensionTypes::PNG->value,
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_image_upload_for_trainer_who_does_not_instruct_the_lesson()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy(null);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::PNG->value,
            'extension'   => AllowedExtensionTypes::PNG->value,
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_allows_attachment_upload_for_trainer_who_instructs_the_lesson()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy($trainer);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadAttachment')
            ->once()
            ->andReturn($this->makeSasResponse(
                AzureBlobOriginRequest::LESSON_ATTACHMENTS,
                $lesson->id,
                AzureBlobDatabaseColumnAliases::ATTACHMENTS,
                AllowedExtensionTypes::PDF,
                1,
            ));
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->postJson('/api/azure-sas-validator/attachment', [
            'mime'            => AllowedMimeTypes::PDF->value,
            'extension'       => AllowedExtensionTypes::PDF->value,
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'        => 1,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_attachment_upload_for_trainer_who_does_not_instruct_the_lesson()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy(null);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadAttachment');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->postJson('/api/azure-sas-validator/attachment', [
            'mime'            => AllowedMimeTypes::PDF->value,
            'extension'       => AllowedExtensionTypes::PDF->value,
            'size'            => 1024,
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'        => 1,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(403);
    }

    // ══════════════════════════════════════════════════════
    // Video — mime, origin e extension inválidos
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_fails_upload_video_with_invalid_mime()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::PNG->value, // image/png não é válido para video
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_video_with_invalid_origin()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::NEWSLETTER->value, // newsletters não aceita video
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_video_with_invalid_extension()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::PDF->value, // pdf não é extensão válida para video
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    // ══════════════════════════════════════════════════════
    // Image — mime, origin e extension inválidos
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_fails_upload_image_with_invalid_mime()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::MP4->value, // video/mp4 não é válido para image
            'extension'   => AllowedExtensionTypes::PNG->value,
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_image_with_invalid_origin()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::PNG->value,
            'extension'   => AllowedExtensionTypes::PNG->value,
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value, // lesson_attachments não aceita image
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_image_with_invalid_extension()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::PNG->value,
            'extension'   => AllowedExtensionTypes::MP4->value, // mp4 não é extensão válida para image
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    // ══════════════════════════════════════════════════════
    // Attachment — mime, origin e extension inválidos
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_fails_upload_attachment_with_invalid_mime()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadAttachment');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'        => AllowedMimeTypes::PNG->value, // image/png não é válido para attachment
            'extension'   => AllowedExtensionTypes::PDF->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'    => 1,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_attachment_with_invalid_origin()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadAttachment');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'        => AllowedMimeTypes::PDF->value,
            'extension'   => AllowedExtensionTypes::PDF->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::ENTITY->value, // válido no enum, mas attachment só aceita lessons
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'    => 1,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_upload_attachment_with_invalid_extension()
    {
        $user    = $this->authenticatedUser();
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadAttachment');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/attachment', [
            'mime'        => AllowedMimeTypes::PDF->value,
            'extension'   => AllowedExtensionTypes::MP4->value, // mp4 não é extensão válida para attachment
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
            'quantity'    => 1,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->postJson('/api/azure-sas-validator/video', [], [
            'Accept' => 'application/json',
        ])->assertStatus(401);

        $this->postJson('/api/azure-sas-validator/image', [], [
            'Accept' => 'application/json',
        ])->assertStatus(401);

        $this->postJson('/api/azure-sas-validator/attachment', [], [
            'Accept' => 'application/json',
        ])->assertStatus(401);

        $this->postJson('/api/azure-sas-validator/read', [], [
            'Accept' => 'application/json',
        ])->assertStatus(401);

        $this->postJson('/api/azure-sas-validator/delete', [], [
            'Accept' => 'application/json',
        ])->assertStatus(401);
    }

    // ══════════════════════════════════════════════════════
    // Read — SAS de leitura pra um blob já enviado
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_returns_correct_structure_for_read_blob()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeReadBlob')
            ->once()
            ->andReturn($this->makeReadOrDeleteSasResponse(AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => ['responseUrl', 'blobPath', 'expiresAt']
        ]);
    }

    #[Test]
    public function it_allows_read_blob_for_student()
    {
        $user   = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson = $this->makeLessonInstructedBy();
        $lesson->node->course->users()->attach($user->id);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeReadBlob')
            ->once()
            ->andReturn($this->makeReadOrDeleteSasResponse(AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_read_blob_with_missing_required_fields()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeReadBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin' => AzureBlobOriginRequest::ENTITY->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_read_blob_with_invalid_origin()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeReadBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin'      => 'not-a-real-origin',
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_read_blob_with_non_existent_origin_id()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeReadBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 99999,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_read_blob_when_field_has_no_stored_file()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeReadBlob')
            ->once()
            ->andThrow(ValidationException::withMessages([
                'input_alias' => 'No file has been uploaded yet for this field.',
            ]));
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_read_blob_for_image_origins()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeReadBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        foreach ([
            [AzureBlobOriginRequest::ENTITY, AzureBlobDatabaseColumnAliases::LOGO],
            [AzureBlobOriginRequest::TENANT, AzureBlobDatabaseColumnAliases::ICON],
            [AzureBlobOriginRequest::NEWSLETTER, AzureBlobDatabaseColumnAliases::MEDIA],
        ] as [$origin, $alias]) {
            $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
                'origin'      => $origin->value,
                'origin_id'   => 1,
                'input_alias' => $alias->value,
            ], [
                'Accept'        => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ])->assertStatus(422);
        }
    }

    #[Test]
    public function it_fails_read_blob_for_lesson_thumbnail()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeReadBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::THUMBNAIL->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    // ══════════════════════════════════════════════════════
    // Read — autorização por matrícula / ownership (AzureBlobPolicy::read)
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_fails_read_video_for_student_not_enrolled()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson  = $this->makeLessonInstructedBy();

        $this->mockReadService(false);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertStatus(403);
    }

    #[Test]
    public function it_fails_read_attachment_for_student_not_enrolled()
    {
        $student    = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson     = $this->makeLessonInstructedBy();
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);

        $this->mockReadService(false);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => $attachment->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
        ])->assertStatus(403);
    }

    #[Test]
    public function it_allows_read_video_for_enrolled_student()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson  = $this->makeLessonInstructedBy();
        $lesson->node->course->users()->attach($student->id);

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertSuccessful()->assertJsonStructure(['data' => ['responseUrl', 'blobPath', 'expiresAt']]);
    }

    #[Test]
    public function it_allows_read_attachment_for_enrolled_student()
    {
        $student    = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson     = $this->makeLessonInstructedBy();
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);
        $lesson->node->course->users()->attach($student->id);

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON_ATTACHMENTS, $attachment->id, AzureBlobDatabaseColumnAliases::ATTACHMENTS);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => $attachment->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_fails_read_video_for_student_enrolled_in_another_course()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson  = $this->makeLessonInstructedBy();
        $other   = $this->makeLessonInstructedBy();
        $other->node->course->users()->attach($student->id);

        $this->mockReadService(false);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertStatus(403);
    }

    #[Test]
    public function it_allows_read_for_enrolled_student_when_course_is_inactive()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson  = $this->makeLessonInstructedBy();
        $course  = $lesson->node->course;
        $course->users()->attach($student->id);
        $course->update(['is_active' => false]);

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_allows_read_for_enrolled_student_when_course_is_soft_deleted()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson  = $this->makeLessonInstructedBy();
        $course  = $lesson->node->course;
        $course->users()->attach($student->id);
        $course->delete();

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_allows_read_for_trainer_who_instructs_the_course()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy($trainer);

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO);

        $this->postRead($trainer, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_fails_read_for_trainer_of_another_course()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy();

        $this->mockReadService(false);

        $this->postRead($trainer, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertStatus(403);
    }

    #[Test]
    public function it_allows_read_attachment_for_trainer_who_instructs_the_course()
    {
        $trainer    = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson     = $this->makeLessonInstructedBy($trainer);
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON_ATTACHMENTS, $attachment->id, AzureBlobDatabaseColumnAliases::ATTACHMENTS);

        $this->postRead($trainer, [
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => $attachment->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_allows_read_for_admin_without_enrollment()
    {
        $admin  = $this->authenticatedUser(RoleNames::ADMIN->value);
        $lesson = $this->makeLessonInstructedBy();

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO);

        $this->postRead($admin, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_fails_read_for_manager_and_director_without_students_enrolled_in_the_course()
    {
        $lesson = $this->makeLessonInstructedBy();

        $this->mockReadService(false);

        foreach ([RoleNames::MANAGER, RoleNames::DIRECTOR] as $role) {
            $user = $this->authenticatedUser($role->value);

            $this->postRead($user, [
                'origin'      => AzureBlobOriginRequest::LESSON->value,
                'origin_id'   => $lesson->id,
                'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
            ])->assertStatus(403);
        }
    }

    #[Test]
    public function it_allows_read_for_manager_when_a_student_of_the_same_customer_is_enrolled()
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $student->update(['customer_id' => $manager->customer_id, 'tenant_id' => $manager->tenant_id]);
        $lesson = $this->makeLessonInstructedBy();
        $lesson->node->course->users()->attach($student->id);

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO);

        $this->postRead($manager, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_fails_read_for_manager_when_enrolled_student_belongs_to_another_customer()
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $student->update(['customer_id' => \App\Models\Customer::factory()->create()->id]);
        $lesson = $this->makeLessonInstructedBy();
        $lesson->node->course->users()->attach($student->id);

        $this->mockReadService(false);

        $this->postRead($manager, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertStatus(403);
    }

    #[Test]
    public function it_allows_read_for_director_when_a_student_of_the_same_tenant_is_enrolled()
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $student  = $this->authenticatedUser(RoleNames::STUDENT->value);
        $student->update(['tenant_id' => $director->tenant_id]);
        $lesson = $this->makeLessonInstructedBy();
        $lesson->node->course->users()->attach($student->id);

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO);

        $this->postRead($director, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_fails_read_for_director_when_enrolled_student_belongs_to_another_tenant()
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $student  = $this->authenticatedUser(RoleNames::STUDENT->value);
        $student->update(['tenant_id' => \App\Models\Tenant::factory()->create()->id]);
        $lesson = $this->makeLessonInstructedBy();
        $lesson->node->course->users()->attach($student->id);

        $this->mockReadService(false);

        $this->postRead($director, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertStatus(403);
    }

    #[Test]
    public function it_allows_read_for_trainer_enrolled_in_a_course_he_does_not_instruct()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy();
        $lesson->node->course->users()->attach($trainer->id);

        $this->mockReadService(true, AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO);

        $this->postRead($trainer, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertSuccessful();
    }

    #[Test]
    public function it_returns_422_for_soft_deleted_lesson_on_read()
    {
        $admin  = $this->authenticatedUser(RoleNames::ADMIN->value);
        $lesson = $this->makeLessonInstructedBy();
        $lesson->delete();

        $this->mockReadService(false);

        $this->postRead($admin, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertStatus(422);
    }

    #[Test]
    public function it_returns_422_instead_of_500_for_non_numeric_origin_id_on_read()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $this->mockReadService(false);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => 'abc',
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertStatus(422);
    }

    #[Test]
    public function it_denies_read_for_not_enrolled_student_when_origin_id_is_sent_as_string()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson  = $this->makeLessonInstructedBy();

        $this->mockReadService(false);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => (string) $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ])->assertStatus(403);
    }

    #[Test]
    public function it_denies_read_attachment_when_its_lesson_was_soft_deleted()
    {
        $student    = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson     = $this->makeLessonInstructedBy();
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);
        $lesson->node->course->users()->attach($student->id);
        $lesson->delete();

        $this->mockReadService(false);

        $this->postRead($student, [
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => $attachment->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
        ])->assertStatus(403);
    }

    #[Test]
    public function it_denies_delete_blob_of_attachment_whose_lesson_was_soft_deleted()
    {
        $admin      = $this->authenticatedUser(RoleNames::ADMIN->value);
        $lesson     = $this->makeLessonInstructedBy();
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $lesson->id]);
        $lesson->delete();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeDeleteBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $this->actingAs($admin)->postJson('/api/azure-sas-validator/delete', [
            'origin'          => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'       => $attachment->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(403);
    }

    #[Test]
    public function it_returns_422_for_read_of_soft_deleted_attachment()
    {
        $admin      = $this->authenticatedUser(RoleNames::ADMIN->value);
        $attachment = LessonAttachment::factory()->create(['lesson_id' => $this->makeLessonInstructedBy()->id]);
        $attachment->delete();

        $this->mockReadService(false);

        $this->postRead($admin, [
            'origin'      => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'   => $attachment->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
        ])->assertStatus(422);
    }

    // ══════════════════════════════════════════════════════
    // Upload / Delete — delegação aos update das policies
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_allows_video_upload_for_admin_on_any_lesson()
    {
        $admin  = $this->authenticatedUser(RoleNames::ADMIN->value);
        $lesson = $this->makeLessonInstructedBy();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadVideo')
            ->once()
            ->andReturn($this->makeSasResponse(AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO, AllowedExtensionTypes::MP4));
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $this->actingAs($admin)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertSuccessful();
    }

    #[Test]
    public function it_denies_video_upload_for_non_instructor_trainer_when_origin_id_is_string()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $this->actingAs($trainer)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => (string) $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(403);
    }

    #[Test]
    public function it_returns_422_for_video_upload_on_soft_deleted_lesson()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy();
        $lesson->delete();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadVideo');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $this->actingAs($trainer)->postJson('/api/azure-sas-validator/video', [
            'mime'        => AllowedMimeTypes::MP4->value,
            'extension'   => AllowedExtensionTypes::MP4->value,
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(422);
    }

    #[Test]
    public function it_denies_image_upload_on_entity_for_non_admin_roles()
    {
        $entity = Entity::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        foreach ([RoleNames::STUDENT, RoleNames::TRAINER, RoleNames::MANAGER, RoleNames::DIRECTOR] as $role) {
            $this->actingAs($this->authenticatedUser($role->value))->postJson('/api/azure-sas-validator/image', [
                'mime'        => AllowedMimeTypes::PNG->value,
                'extension'   => AllowedExtensionTypes::PNG->value,
                'size'        => 512,
                'origin'      => AzureBlobOriginRequest::ENTITY->value,
                'origin_id'   => $entity->id,
                'input_alias' => AzureBlobDatabaseColumnAliases::LOGO->value,
            ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(403);
        }
    }

    #[Test]
    public function it_denies_image_upload_on_newsletter_of_another_author_for_director_and_manager()
    {
        $newsletter = Newsletter::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeUploadImage');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        foreach ([RoleNames::DIRECTOR, RoleNames::MANAGER] as $role) {
            $this->actingAs($this->authenticatedUser($role->value))->postJson('/api/azure-sas-validator/image', [
                'mime'        => AllowedMimeTypes::PNG->value,
                'extension'   => AllowedExtensionTypes::PNG->value,
                'size'        => 512,
                'origin'      => AzureBlobOriginRequest::NEWSLETTER->value,
                'origin_id'   => $newsletter->id,
                'input_alias' => AzureBlobDatabaseColumnAliases::MEDIA->value,
            ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(403);
        }
    }

    #[Test]
    public function it_allows_image_upload_on_own_newsletter()
    {
        $trainer    = $this->authenticatedUser(RoleNames::TRAINER->value);
        $newsletter = Newsletter::factory()->create(['user_id' => $trainer->id]);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeUploadImage')
            ->once()
            ->andReturn($this->makeSasResponse(AzureBlobOriginRequest::NEWSLETTER, $newsletter->id, AzureBlobDatabaseColumnAliases::MEDIA, AllowedExtensionTypes::PNG));
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $this->actingAs($trainer)->postJson('/api/azure-sas-validator/image', [
            'mime'        => AllowedMimeTypes::PNG->value,
            'extension'   => AllowedExtensionTypes::PNG->value,
            'size'        => 512,
            'origin'      => AzureBlobOriginRequest::NEWSLETTER->value,
            'origin_id'   => $newsletter->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::MEDIA->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertSuccessful();
    }

    #[Test]
    public function it_denies_delete_blob_for_student_and_non_instructor_trainer_when_origin_id_is_string()
    {
        $lesson = $this->makeLessonInstructedBy();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeDeleteBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        foreach ([RoleNames::STUDENT, RoleNames::TRAINER] as $role) {
            $this->actingAs($this->authenticatedUser($role->value))->postJson('/api/azure-sas-validator/delete', [
                'origin'      => AzureBlobOriginRequest::LESSON->value,
                'origin_id'   => (string) $lesson->id,
                'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
            ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(403);
        }
    }

    #[Test]
    public function it_returns_422_for_delete_blob_on_soft_deleted_lesson()
    {
        $admin  = $this->authenticatedUser(RoleNames::ADMIN->value);
        $lesson = $this->makeLessonInstructedBy();
        $lesson->delete();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeDeleteBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $this->actingAs($admin)->postJson('/api/azure-sas-validator/delete', [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(422);
    }

    // ══════════════════════════════════════════════════════
    // Delete — SAS de delete pra um blob já enviado
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_returns_correct_structure_for_delete_blob()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy($trainer);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeDeleteBlob')
            ->once()
            ->andReturn($this->makeReadOrDeleteSasResponse(AzureBlobOriginRequest::LESSON, $lesson->id, AzureBlobDatabaseColumnAliases::VIDEO));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->postJson('/api/azure-sas-validator/delete', [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => ['responseUrl', 'blobPath', 'expiresAt']
        ]);
    }

    #[Test]
    public function it_fails_delete_blob_for_unauthorized_role()
    {
        $user    = $this->authenticatedUser(RoleNames::STUDENT->value);
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeDeleteBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/delete', [
            'origin'      => AzureBlobOriginRequest::ENTITY->value,
            'origin_id'   => 1,
            'input_alias' => AzureBlobDatabaseColumnAliases::LOGO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_fails_delete_blob_for_trainer_who_does_not_instruct_the_lesson()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson  = $this->makeLessonInstructedBy(null);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeDeleteBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->postJson('/api/azure-sas-validator/delete', [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_fails_delete_blob_with_missing_required_fields()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeDeleteBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/delete', [
            'origin' => AzureBlobOriginRequest::ENTITY->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_delete_blob_with_non_existent_origin_id()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeDeleteBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/delete', [
            'origin'      => AzureBlobOriginRequest::ENTITY->value,
            'origin_id'   => 99999,
            'input_alias' => AzureBlobDatabaseColumnAliases::LOGO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    // ══════════════════════════════════════════════════════
    // origin_children para lesson_attachments (read/delete)
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_returns_correct_structure_for_read_blob_with_lesson_attachment_origin()
    {
        $user = $this->authenticatedUser();
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => Lesson::factory()->create()->id,
        ]);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeReadBlob')
            ->once()
            ->andReturn($this->makeReadOrDeleteSasResponse(AzureBlobOriginRequest::LESSON_ATTACHMENTS, $attachment->id, AzureBlobDatabaseColumnAliases::ATTACHMENTS));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin'          => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'       => $attachment->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_read_blob_when_origin_children_present_but_origin_is_not_lesson_attachments()
    {
        $user   = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeReadBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/read', [
            'origin'          => AzureBlobOriginRequest::LESSON->value,
            'origin_id'       => $lesson->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::VIDEO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_returns_correct_structure_for_delete_blob_with_lesson_attachment_origin()
    {
        $user = $this->authenticatedUser();
        $attachment = LessonAttachment::factory()->create([
            'lesson_id' => Lesson::factory()->create()->id,
        ]);

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldReceive('validateBeforeDeleteBlob')
            ->once()
            ->andReturn($this->makeReadOrDeleteSasResponse(AzureBlobOriginRequest::LESSON_ATTACHMENTS, $attachment->id, AzureBlobDatabaseColumnAliases::ATTACHMENTS));

        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/delete', [
            'origin'          => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'origin_id'       => $attachment->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_delete_blob_when_origin_children_present_but_origin_is_not_lesson_attachments()
    {
        $user   = $this->authenticatedUser();
        $entity = Entity::factory()->create();

        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $service->shouldNotReceive('validateBeforeDeleteBlob');
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/azure-sas-validator/delete', [
            'origin'          => AzureBlobOriginRequest::ENTITY->value,
            'origin_id'       => $entity->id,
            'origin_children' => AzureBlobOriginRequest::LESSON_ATTACHMENTS->value,
            'input_alias'     => AzureBlobDatabaseColumnAliases::LOGO->value,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }
}
