<?php

namespace Service;

use App\Actions\Implementation\AzureActions\AzureBlobGetSasUrlGeneratorAction;
use App\Actions\Implementation\AzureActions\AzureBlobSasCreateUrlGeneratorAction;
use App\DTO\Response\AzureBlobSasResponseDTO;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\AzureBlobOriginRequest;
use App\Enums\AzureBlobSignedPermissions;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\Tenant;
use App\Services\Implementation\Azure\AzureBlobSasGeneratorService;
use App\Validators\Azure\AzureSasGeneratorValidator;
use App\Validators\Azure\AzureSasOriginValidator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cobre os recursos de mídia adicionados em tenants (icon, vinheta) e courses (thumbnail, vinheta).
 */
class AzureSasGeneratorServiceMediaTest extends TestCase
{
    private const PRIVATE_CONTAINER = 'test-container';
    private const PUBLIC_CONTAINER  = 'test-container-public';

    private AzureBlobSasGeneratorService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure.name'             => 'testaccount',
            'filesystems.disks.azure.key'              => 'YWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYWFhYQ==',
            'filesystems.disks.azure.container'        => self::PRIVATE_CONTAINER,
            'filesystems.disks.azure_public.container' => self::PUBLIC_CONTAINER,
        ]);

        $this->service = new AzureBlobSasGeneratorService(new AzureSasGeneratorValidator(), new AzureSasOriginValidator());
    }

    private function uploadExtras(): array
    {
        return [
            'sas_permission'   => AzureBlobSignedPermissions::CREATION->value . AzureBlobSignedPermissions::WRITE->value,
            'generator_action' => AzureBlobSasCreateUrlGeneratorAction::class,
        ];
    }

    private function readExtras(): array
    {
        return [
            'sas_permission'   => AzureBlobSignedPermissions::READ->value,
            'generator_action' => AzureBlobGetSasUrlGeneratorAction::class,
        ];
    }

    private function deleteExtras(): array
    {
        return [
            'sas_permission'   => AzureBlobSignedPermissions::DELETION->value,
            'generator_action' => AzureBlobGetSasUrlGeneratorAction::class,
        ];
    }

    private function subject(string $container, string $blobPath): string
    {
        return "/blobServices/default/containers/{$container}/blobs/{$blobPath}";
    }

    private function iconDto(array $overrides = []): AzureSasGeneratorServiceDTO
    {
        return AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/x-icon',
            'extension'   => 'ico',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::TENANT->value,
            'origin_id'   => Tenant::factory()->create()->id,
            'input_alias' => 'icon',
        ], $overrides));
    }

    private function videoIntroDto(array $overrides = []): AzureSasGeneratorServiceDTO
    {
        return AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => Course::factory()->create()->id,
            'input_alias' => 'video_intro',
        ], $overrides));
    }

    private function imageDto(array $overrides = []): AzureSasGeneratorServiceDTO
    {
        return AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => Course::factory()->create()->id,
            'input_alias' => 'thumbnail',
        ], $overrides));
    }

    private function videoDto(array $overrides = []): AzureSasGeneratorServiceDTO
    {
        return AzureSasGeneratorServiceDTO::fromArray(array_merge($this->uploadExtras(), [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => Lesson::factory()->create()->id,
            'input_alias' => 'video',
        ], $overrides));
    }

    private function assertFailsOn(string $field, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Expected a ValidationException on '{$field}'.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    // ══════════════════════════════════════════════════════
    //  ICON (somente tenants)
    // ══════════════════════════════════════════════════════

    #[Test]
    #[DataProvider('iconMimes')]
    public function it_returns_dto_for_icon_upload_with_both_ico_mimes(string $mime): void
    {
        $dto = $this->iconDto(['mime' => $mime]);

        $result = $this->service->validateBeforeUploadIcon($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
        $this->assertStringStartsWith("tenants/{$dto->origin_id}/icon_", $result->blobPath);
        $this->assertStringEndsWith('.ico', $result->blobPath);
    }

    public static function iconMimes(): array
    {
        return [
            'image/x-icon'             => ['image/x-icon'],
            'image/vnd.microsoft.icon' => ['image/vnd.microsoft.icon'],
        ];
    }

    #[Test]
    public function it_sends_icon_to_the_public_container(): void
    {
        $result = $this->service->validateBeforeUploadIcon($this->iconDto());

        $this->assertStringContainsString('/' . self::PUBLIC_CONTAINER . '/tenants/', $result->responseUrl);
    }

    #[Test]
    #[DataProvider('nonTenantOrigins')]
    public function it_rejects_icon_for_origins_other_than_tenants(string $origin): void
    {
        $this->assertFailsOn('origin', fn () => $this->service->validateBeforeUploadIcon(
            $this->iconDto(['origin' => $origin, 'origin_id' => 1])
        ));
    }

    public static function nonTenantOrigins(): array
    {
        return [
            'entities'   => [AzureBlobOriginRequest::ENTITY->value],
            'newsletters' => [AzureBlobOriginRequest::NEWSLETTER->value],
            'lessons'    => [AzureBlobOriginRequest::LESSON->value],
            'courses'    => [AzureBlobOriginRequest::COURSE->value],
        ];
    }

    #[Test]
    public function it_rejects_icon_with_png_mime(): void
    {
        $this->assertFailsOn('mime', fn () => $this->service->validateBeforeUploadIcon(
            $this->iconDto(['mime' => 'image/png', 'extension' => 'png'])
        ));
    }

    #[Test]
    public function it_rejects_icon_with_extension_that_does_not_match_the_mime(): void
    {
        $this->assertFailsOn('extension', fn () => $this->service->validateBeforeUploadIcon(
            $this->iconDto(['extension' => 'png'])
        ));
    }

    #[Test]
    public function it_accepts_icon_exactly_at_the_size_limit_and_rejects_above_it(): void
    {
        $this->assertInstanceOf(
            AzureBlobSasResponseDTO::class,
            $this->service->validateBeforeUploadIcon($this->iconDto(['size' => 2048]))
        );

        $this->assertFailsOn('size', fn () => $this->service->validateBeforeUploadIcon(
            $this->iconDto(['size' => 2049])
        ));
    }

    #[Test]
    public function it_rejects_icon_for_a_non_existent_tenant(): void
    {
        $this->assertFailsOn('origin_id', fn () => $this->service->validateBeforeUploadIcon(
            $this->iconDto(['origin_id' => 99999])
        ));
    }

    #[Test]
    public function it_rejects_icon_with_an_alias_that_is_not_a_tenant_column(): void
    {
        // tenants não possui a coluna media_path
        $this->assertFailsOn('input_alias', fn () => $this->service->validateBeforeUploadIcon(
            $this->iconDto(['input_alias' => 'media'])
        ));
    }

    #[Test]
    public function it_rejects_icon_with_quantity(): void
    {
        $this->assertFailsOn('quantity', fn () => $this->service->validateBeforeUploadIcon(
            $this->iconDto(['quantity' => 2])
        ));
    }

    // ══════════════════════════════════════════════════════
    //  VIDEO INTRO / vinheta (courses e tenants)
    // ══════════════════════════════════════════════════════

    #[Test]
    #[DataProvider('videoIntroOrigins')]
    public function it_returns_dto_for_video_intro_upload(string $origin, callable $factory): void
    {
        $dto = $this->videoIntroDto(['origin' => $origin, 'origin_id' => $factory()->id]);

        $result = $this->service->validateBeforeUploadVideoIntro($dto);

        $this->assertInstanceOf(AzureBlobSasResponseDTO::class, $result);
        $this->assertStringStartsWith("{$origin}/{$dto->origin_id}/video_intro_", $result->blobPath);
        $this->assertStringEndsWith('.mp4', $result->blobPath);
    }

    public static function videoIntroOrigins(): array
    {
        return [
            'courses' => [AzureBlobOriginRequest::COURSE->value, fn () => Course::factory()->create()],
            'tenants' => [AzureBlobOriginRequest::TENANT->value, fn () => Tenant::factory()->create()],
        ];
    }

    #[Test]
    public function it_sends_video_intro_to_the_private_container(): void
    {
        $result = $this->service->validateBeforeUploadVideoIntro($this->videoIntroDto());

        $this->assertStringContainsString('/' . self::PRIVATE_CONTAINER . '/courses/', $result->responseUrl);
        $this->assertStringNotContainsString(self::PUBLIC_CONTAINER, $result->responseUrl);
    }

    #[Test]
    #[DataProvider('originsNotAllowedForVideoIntro')]
    public function it_rejects_video_intro_for_other_origins(string $origin): void
    {
        $this->assertFailsOn('origin', fn () => $this->service->validateBeforeUploadVideoIntro(
            $this->videoIntroDto(['origin' => $origin, 'origin_id' => 1])
        ));
    }

    public static function originsNotAllowedForVideoIntro(): array
    {
        return [
            'lessons'     => [AzureBlobOriginRequest::LESSON->value],
            'entities'    => [AzureBlobOriginRequest::ENTITY->value],
            'newsletters' => [AzureBlobOriginRequest::NEWSLETTER->value],
        ];
    }

    #[Test]
    #[DataProvider('aliasesNotAllowedForVideoIntro')]
    public function it_rejects_video_intro_with_any_alias_other_than_video_intro(string $alias): void
    {
        $this->assertFailsOn('input_alias', fn () => $this->service->validateBeforeUploadVideoIntro(
            $this->videoIntroDto(['input_alias' => $alias])
        ));
    }

    public static function aliasesNotAllowedForVideoIntro(): array
    {
        return [
            'video'     => ['video'],
            'thumbnail' => ['thumbnail'],
            'logo'      => ['logo'],
        ];
    }

    #[Test]
    public function it_accepts_video_intro_exactly_at_the_size_limit_and_rejects_above_it(): void
    {
        $this->assertInstanceOf(
            AzureBlobSasResponseDTO::class,
            $this->service->validateBeforeUploadVideoIntro($this->videoIntroDto(['size' => 153600]))
        );

        $this->assertFailsOn('size', fn () => $this->service->validateBeforeUploadVideoIntro(
            $this->videoIntroDto(['size' => 153601])
        ));
    }

    #[Test]
    public function it_rejects_video_intro_with_non_video_mime(): void
    {
        $this->assertFailsOn('mime', fn () => $this->service->validateBeforeUploadVideoIntro(
            $this->videoIntroDto(['mime' => 'image/png', 'extension' => 'png'])
        ));
    }

    #[Test]
    public function it_rejects_video_intro_for_a_non_existent_course(): void
    {
        $this->assertFailsOn('origin_id', fn () => $this->service->validateBeforeUploadVideoIntro(
            $this->videoIntroDto(['origin_id' => 99999])
        ));
    }

    // ══════════════════════════════════════════════════════
    //  VIDEO: agora somente lessons, alias video
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_rejects_regular_video_for_courses(): void
    {
        $this->assertFailsOn('origin', fn () => $this->service->validateBeforeUploadVideo(
            $this->videoDto([
                'origin'      => AzureBlobOriginRequest::COURSE->value,
                'origin_id'   => Course::factory()->create()->id,
            ])
        ));
    }

    #[Test]
    #[DataProvider('aliasesNotAllowedForVideo')]
    public function it_rejects_regular_video_with_an_alias_other_than_video(string $alias): void
    {
        $this->assertFailsOn('input_alias', fn () => $this->service->validateBeforeUploadVideo(
            $this->videoDto(['input_alias' => $alias])
        ));
    }

    public static function aliasesNotAllowedForVideo(): array
    {
        return [
            'video_intro' => ['video_intro'],
            'thumbnail'   => ['thumbnail'],
        ];
    }

    #[Test]
    public function it_accepts_regular_video_up_to_1_5_gb_and_rejects_above_it(): void
    {
        $this->assertInstanceOf(
            AzureBlobSasResponseDTO::class,
            $this->service->validateBeforeUploadVideo($this->videoDto(['size' => 1572864]))
        );

        $this->assertFailsOn('size', fn () => $this->service->validateBeforeUploadVideo(
            $this->videoDto(['size' => 1572865])
        ));
    }

    // ══════════════════════════════════════════════════════
    //  IMAGE em courses: somente thumbnail
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_returns_dto_for_course_thumbnail_on_the_public_container(): void
    {
        $dto = $this->imageDto();

        $result = $this->service->validateBeforeUploadImage($dto);

        $this->assertStringStartsWith("courses/{$dto->origin_id}/thumbnail_", $result->blobPath);
        $this->assertStringContainsString('/' . self::PUBLIC_CONTAINER . '/courses/', $result->responseUrl);
    }

    #[Test]
    #[DataProvider('aliasesNotAllowedForCourseImage')]
    public function it_rejects_course_image_with_an_alias_other_than_thumbnail(string $alias): void
    {
        $this->assertFailsOn('input_alias', fn () => $this->service->validateBeforeUploadImage(
            $this->imageDto(['input_alias' => $alias])
        ));
    }

    public static function aliasesNotAllowedForCourseImage(): array
    {
        return [
            'video'       => ['video'],
            'video_intro' => ['video_intro'],
            'logo'        => ['logo'],
        ];
    }

    #[Test]
    public function it_keeps_other_image_origins_free_of_the_thumbnail_restriction(): void
    {
        $entity = Entity::factory()->create();

        $result = $this->service->validateBeforeUploadImage($this->imageDto([
            'origin'      => AzureBlobOriginRequest::ENTITY->value,
            'origin_id'   => $entity->id,
            'input_alias' => 'logo',
        ]));

        $this->assertStringStartsWith("entities/{$entity->id}/logo_", $result->blobPath);
    }

    // ══════════════════════════════════════════════════════
    //  READ da vinheta
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_returns_a_read_sas_for_a_course_video_intro(): void
    {
        $course = Course::factory()->create();
        $course->update(['video_path' => $this->subject(self::PRIVATE_CONTAINER, "courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4")]);

        $result = $this->service->validateBeforeReadBlob(AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => $course->id,
            'input_alias' => 'video_intro',
        ])));

        $this->assertSame("courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4", $result->blobPath);
        $this->assertStringContainsString('/' . self::PRIVATE_CONTAINER . '/courses/', $result->responseUrl);
        $this->assertStringContainsString('sig=', $result->responseUrl);
    }

    #[Test]
    public function it_returns_a_read_sas_for_a_tenant_video_intro(): void
    {
        $tenant = Tenant::factory()->create();
        $tenant->update(['video_path' => $this->subject(self::PRIVATE_CONTAINER, "tenants/{$tenant->id}/video_intro_2026-01-01-10-00-00.mp4")]);

        $result = $this->service->validateBeforeReadBlob(AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin'      => AzureBlobOriginRequest::TENANT->value,
            'origin_id'   => $tenant->id,
            'input_alias' => 'video_intro',
        ])));

        $this->assertSame("tenants/{$tenant->id}/video_intro_2026-01-01-10-00-00.mp4", $result->blobPath);
    }

    #[Test]
    #[DataProvider('aliasesNotAllowedForVideoIntroRead')]
    public function it_rejects_read_of_courses_with_an_alias_other_than_video_intro(string $alias): void
    {
        $this->assertFailsOn('input_alias', fn () => $this->service->validateBeforeReadBlob(
            AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
                'origin'      => AzureBlobOriginRequest::COURSE->value,
                'origin_id'   => Course::factory()->create()->id,
                'input_alias' => $alias,
            ]))
        ));
    }

    public static function aliasesNotAllowedForVideoIntroRead(): array
    {
        return [
            'video'       => ['video'],
            'attachments' => ['attachments'],
            'thumbnail'   => ['thumbnail'],
        ];
    }

    #[Test]
    public function it_still_requires_the_video_alias_to_read_lessons(): void
    {
        $this->assertFailsOn('input_alias', fn () => $this->service->validateBeforeReadBlob(
            AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
                'origin'      => AzureBlobOriginRequest::LESSON->value,
                'origin_id'   => Lesson::factory()->create()->id,
                'input_alias' => 'video_intro',
            ]))
        ));
    }

    // ══════════════════════════════════════════════════════
    //  DELETE em courses
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_returns_a_delete_sas_for_a_course_thumbnail_on_the_public_container(): void
    {
        $course = Course::factory()->create();
        $course->update(['thumbnail_path' => $this->subject(self::PUBLIC_CONTAINER, "courses/{$course->id}/thumbnail_2026-01-01-10-00-00.png")]);

        $result = $this->service->validateBeforeDeleteBlob(AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => $course->id,
            'input_alias' => 'thumbnail',
        ])));

        $this->assertSame("courses/{$course->id}/thumbnail_2026-01-01-10-00-00.png", $result->blobPath);
        $this->assertStringContainsString('/' . self::PUBLIC_CONTAINER . '/courses/', $result->responseUrl);
    }

    #[Test]
    public function it_returns_a_delete_sas_for_a_course_video_intro(): void
    {
        $course = Course::factory()->create();
        $course->update(['video_path' => $this->subject(self::PRIVATE_CONTAINER, "courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4")]);

        $result = $this->service->validateBeforeDeleteBlob(AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => $course->id,
            'input_alias' => 'video_intro',
        ])));

        $this->assertSame("courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4", $result->blobPath);
    }

    #[Test]
    public function it_rejects_delete_with_an_alias_that_is_not_a_course_column(): void
    {
        // courses não possui a coluna logo
        $this->assertFailsOn('input_alias', fn () => $this->service->validateBeforeDeleteBlob(
            AzureSasGeneratorServiceDTO::fromArray(array_merge($this->deleteExtras(), [
                'origin'      => AzureBlobOriginRequest::COURSE->value,
                'origin_id'   => Course::factory()->create()->id,
                'input_alias' => 'logo',
            ]))
        ));
    }

    // ══════════════════════════════════════════════════════
    //  Checagem de prefixo: o blob precisa pertencer ao registro
    // ══════════════════════════════════════════════════════

    #[Test]
    #[DataProvider('readAndDeleteActions')]
    public function it_refuses_a_course_blob_that_belongs_to_another_record(string $method, string $extras): void
    {
        $course = Course::factory()->create();
        $other  = Course::factory()->create();
        $course->update(['video_path' => $this->subject(self::PRIVATE_CONTAINER, "courses/{$other->id}/video_intro_2026-01-01-10-00-00.mp4")]);

        $this->expectException(ModelNotFoundException::class);

        $this->service->{$method}(AzureSasGeneratorServiceDTO::fromArray(array_merge($this->{$extras}(), [
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => $course->id,
            'input_alias' => 'video_intro',
        ])));
    }

    #[Test]
    #[DataProvider('readAndDeleteActions')]
    public function it_refuses_a_lesson_video_pointing_at_a_blob_of_another_origin(string $method, string $extras): void
    {
        $lesson = Lesson::factory()->create();
        $lesson->update(['video_path' => $this->subject(self::PRIVATE_CONTAINER, 'courses/1/video_intro_2026-01-01-10-00-00.mp4')]);

        $this->expectException(ModelNotFoundException::class);

        $this->service->{$method}(AzureSasGeneratorServiceDTO::fromArray(array_merge($this->{$extras}(), [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ])));
    }

    #[Test]
    public function it_refuses_an_external_link_stored_as_video_path(): void
    {
        $lesson = Lesson::factory()->create();
        $lesson->update(['video_path' => 'https://vimeo.com/123456']);

        $this->expectException(ModelNotFoundException::class);

        $this->service->validateBeforeReadBlob(AzureSasGeneratorServiceDTO::fromArray(array_merge($this->readExtras(), [
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ])));
    }

    public static function readAndDeleteActions(): array
    {
        return [
            'read'   => ['validateBeforeReadBlob', 'readExtras'],
            'delete' => ['validateBeforeDeleteBlob', 'deleteExtras'],
        ];
    }
}
