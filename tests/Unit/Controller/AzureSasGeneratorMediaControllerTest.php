<?php

namespace Controller;

use App\DTO\Response\AzureBlobSasResponseDTO;
use App\Enums\AzureBlobOriginRequest;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Contracts\Azure\AzureBlobSasGeneratorServiceInterface;
use Carbon\Carbon;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Rotas de upload/leitura/exclusão de mídia de tenants (icon, vinheta) e courses (thumbnail, vinheta).
 */
class AzureSasGeneratorMediaControllerTest extends TestCase
{
    private function sasResponse(string $blobPath): AzureBlobSasResponseDTO
    {
        return AzureBlobSasResponseDTO::fromArray([
            'responseUrl' => "https://testaccount.blob.core.windows.net/test-container/{$blobPath}?sas=token",
            'blobPath'    => $blobPath,
            'sasToken'    => 'sas=token',
            'expiresAt'   => Carbon::now()->addHour(),
        ]);
    }

    private function mockService(): MockInterface
    {
        $service = Mockery::mock(AzureBlobSasGeneratorServiceInterface::class);
        $this->app->instance(AzureBlobSasGeneratorServiceInterface::class, $service);

        return $service;
    }

    private function postAs(User $user, string $uri, array $payload)
    {
        return $this->actingAs($user)->postJson("/api/azure-sas-validator/{$uri}", $payload, [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);
    }

    /**
     * O corpo de erro usa ApiExceptionResource (não o formato padrão do Laravel),
     * então confere se a mensagem cita o campo inválido.
     */
    private function assertErrorMentions($response, string $field): void
    {
        $content = $response->getContent();

        $this->assertTrue(
            str_contains($content, $field) || str_contains($content, str_replace('_', ' ', $field)),
            "The 422 body does not mention '{$field}': {$content}"
        );
    }

    private function iconPayload(array $overrides = []): array
    {
        return array_merge([
            'mime'        => 'image/x-icon',
            'extension'   => 'ico',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::TENANT->value,
            'origin_id'   => Tenant::factory()->create()->id,
            'input_alias' => 'icon',
        ], $overrides);
    }

    private function videoIntroPayload(array $overrides = []): array
    {
        return array_merge([
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => Course::factory()->create()->id,
            'input_alias' => 'video_intro',
        ], $overrides);
    }

    private function thumbnailPayload(array $overrides = []): array
    {
        return array_merge([
            'mime'        => 'image/png',
            'extension'   => 'png',
            'size'        => 1024,
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => Course::factory()->create()->id,
            'input_alias' => 'thumbnail',
        ], $overrides);
    }

    // ══════════════════════════════════════════════════════
    //  POST /icon
    // ══════════════════════════════════════════════════════

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_returns_correct_structure_for_icon_upload(string $role): void
    {
        $payload = $this->iconPayload();
        $this->mockService()
            ->shouldReceive('validateBeforeUploadIcon')
            ->once()
            ->andReturn($this->sasResponse("tenants/{$payload['origin_id']}/icon_2026-01-01-10-00-00.ico"));

        $response = $this->postAs($this->authenticatedUser($role), 'icon', $payload);

        $response->assertSuccessful();
        $response->assertJsonStructure(['data' => ['responseUrl', 'blobPath', 'expiresAt']]);
        $this->assertStringEndsWith('.ico', $response->json('data.blobPath'));
    }

    #[Test]
    public function it_accepts_the_microsoft_icon_mime_on_icon_upload(): void
    {
        $payload = $this->iconPayload(['mime' => 'image/vnd.microsoft.icon']);
        $this->mockService()
            ->shouldReceive('validateBeforeUploadIcon')
            ->once()
            ->andReturn($this->sasResponse("tenants/{$payload['origin_id']}/icon_2026-01-01-10-00-00.ico"));

        $this->postAs($this->authenticatedUser(), 'icon', $payload)->assertSuccessful();
    }

    #[Test]
    #[DataProvider('rolesWithoutIconAccess')]
    public function it_returns_403_on_icon_upload_for_roles_other_than_admin_and_developer(string $role): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadIcon');

        $this->postAs($this->authenticatedUser($role), 'icon', $this->iconPayload())->assertStatus(403);
    }

    public static function rolesWithoutIconAccess(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }

    #[Test]
    #[DataProvider('invalidIconPayloads')]
    public function it_returns_422_on_icon_upload_with_invalid_payload(array $overrides, string $field): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadIcon');

        $response = $this->postAs($this->authenticatedUser(), 'icon', $this->iconPayload($overrides));

        $response->assertStatus(422);
        $this->assertErrorMentions($response, $field);
    }

    public static function invalidIconPayloads(): array
    {
        return [
            'origin is not tenants'  => [['origin' => 'entities', 'origin_id' => 1], 'origin'],
            'png mime'               => [['mime' => 'image/png', 'extension' => 'png'], 'mime'],
            'size above the limit'   => [['size' => 2049], 'size'],
            'quantity is prohibited' => [['quantity' => 2], 'quantity'],
            'unknown tenant'         => [['origin_id' => 99999], 'origin_id'],
            'unknown origin (authorize defers to the rules)' => [['origin' => 'not_an_origin'], 'origin'],
            'non integer origin_id (authorize defers to the rules)' => [['origin_id' => 'abc'], 'origin_id'],
        ];
    }

    // ══════════════════════════════════════════════════════
    //  POST /video-intro
    // ══════════════════════════════════════════════════════

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_returns_correct_structure_for_video_intro_upload_on_a_course(string $role): void
    {
        $payload = $this->videoIntroPayload();
        $this->mockService()
            ->shouldReceive('validateBeforeUploadVideoIntro')
            ->once()
            ->andReturn($this->sasResponse("courses/{$payload['origin_id']}/video_intro_2026-01-01-10-00-00.mp4"));

        $response = $this->postAs($this->authenticatedUser($role), 'video-intro', $payload);

        $response->assertSuccessful();
        $response->assertJsonStructure(['data' => ['responseUrl', 'blobPath', 'expiresAt']]);
        $this->assertStringContainsString('video_intro_', $response->json('data.blobPath'));
    }

    #[Test]
    public function it_returns_correct_structure_for_video_intro_upload_on_a_tenant(): void
    {
        $payload = $this->videoIntroPayload([
            'origin'    => AzureBlobOriginRequest::TENANT->value,
            'origin_id' => Tenant::factory()->create()->id,
        ]);
        $this->mockService()
            ->shouldReceive('validateBeforeUploadVideoIntro')
            ->once()
            ->andReturn($this->sasResponse("tenants/{$payload['origin_id']}/video_intro_2026-01-01-10-00-00.mp4"));

        $this->postAs($this->authenticatedUser(), 'video-intro', $payload)->assertSuccessful();
    }

    #[Test]
    public function it_allows_a_trainer_to_upload_the_video_intro_of_the_course_they_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course  = Course::factory()->create(['instructor_id' => $trainer->id]);
        $this->mockService()
            ->shouldReceive('validateBeforeUploadVideoIntro')
            ->once()
            ->andReturn($this->sasResponse("courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4"));

        $this->postAs($trainer, 'video-intro', $this->videoIntroPayload(['origin_id' => $course->id]))->assertSuccessful();
    }

    #[Test]
    public function it_denies_a_trainer_the_video_intro_of_a_course_they_do_not_instruct(): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadVideoIntro');

        $this->postAs($this->authenticatedUser(RoleNames::TRAINER->value), 'video-intro', $this->videoIntroPayload())
            ->assertStatus(403);
    }

    #[Test]
    public function it_denies_a_trainer_the_video_intro_of_a_tenant(): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadVideoIntro');

        $payload = $this->videoIntroPayload([
            'origin'    => AzureBlobOriginRequest::TENANT->value,
            'origin_id' => Tenant::factory()->create()->id,
        ]);

        $this->postAs($this->authenticatedUser(RoleNames::TRAINER->value), 'video-intro', $payload)->assertStatus(403);
    }

    #[Test]
    #[DataProvider('rolesWithoutVideoAccess')]
    public function it_returns_403_on_video_intro_upload_for_roles_without_access(string $role): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadVideoIntro');

        $this->postAs($this->authenticatedUser($role), 'video-intro', $this->videoIntroPayload())->assertStatus(403);
    }

    public static function rolesWithoutVideoAccess(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }

    #[Test]
    #[DataProvider('invalidVideoIntroPayloads')]
    public function it_returns_422_on_video_intro_upload_with_invalid_payload(array $overrides, string $field): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadVideoIntro');

        $response = $this->postAs($this->authenticatedUser(), 'video-intro', $this->videoIntroPayload($overrides));

        $response->assertStatus(422);
        $this->assertErrorMentions($response, $field);
    }

    public static function invalidVideoIntroPayloads(): array
    {
        return [
            'origin is lessons'        => [['origin' => 'lessons', 'origin_id' => 1], 'origin'],
            'size above 150 MB'        => [['size' => 153601], 'size'],
            'png mime'                 => [['mime' => 'image/png', 'extension' => 'png'], 'mime'],
            'unknown course'           => [['origin_id' => 99999], 'origin_id'],
            'quantity is prohibited'   => [['quantity' => 2], 'quantity'],
            'unknown origin (authorize defers to the rules)' => [['origin' => 'not_an_origin'], 'origin'],
            'non integer origin_id (authorize defers to the rules)' => [['origin_id' => 'abc'], 'origin_id'],
        ];
    }

    // ══════════════════════════════════════════════════════
    //  POST /video — agora somente lessons
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_returns_422_when_the_regular_video_upload_targets_a_course(): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadVideo');

        $response = $this->postAs($this->authenticatedUser(), 'video', $this->videoIntroPayload(['input_alias' => 'video']));

        $response->assertStatus(422);
        $this->assertErrorMentions($response, 'origin');
    }

    #[Test]
    public function it_accepts_a_regular_video_up_to_1_5_gb_and_rejects_above_it(): void
    {
        $lesson = Lesson::factory()->create();
        $payload = [
            'mime'        => 'video/mp4',
            'extension'   => 'mp4',
            'size'        => 1572864,
            'origin'      => AzureBlobOriginRequest::LESSON->value,
            'origin_id'   => $lesson->id,
            'input_alias' => 'video',
        ];

        $this->mockService()
            ->shouldReceive('validateBeforeUploadVideo')
            ->once()
            ->andReturn($this->sasResponse("lessons/{$lesson->id}/video_2026-01-01-10-00-00.mp4"));

        $this->postAs($this->authenticatedUser(), 'video', $payload)->assertSuccessful();

        $this->postAs($this->authenticatedUser(), 'video', array_merge($payload, ['size' => 1572865]))->assertStatus(422);
    }

    // ══════════════════════════════════════════════════════
    //  POST /image — courses somente com thumbnail
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_allows_a_trainer_to_upload_the_thumbnail_of_the_course_they_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course  = Course::factory()->create(['instructor_id' => $trainer->id]);
        $this->mockService()
            ->shouldReceive('validateBeforeUploadImage')
            ->once()
            ->andReturn($this->sasResponse("courses/{$course->id}/thumbnail_2026-01-01-10-00-00.png"));

        $response = $this->postAs($trainer, 'image', $this->thumbnailPayload(['origin_id' => $course->id]));

        $response->assertSuccessful();
        $this->assertStringContainsString('thumbnail_', $response->json('data.blobPath'));
    }

    #[Test]
    public function it_denies_a_trainer_the_thumbnail_of_a_course_they_do_not_instruct(): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadImage');

        $this->postAs($this->authenticatedUser(RoleNames::TRAINER->value), 'image', $this->thumbnailPayload())
            ->assertStatus(403);
    }

    #[Test]
    #[DataProvider('directorAndManager')]
    public function it_denies_director_and_manager_the_thumbnail_of_a_course(string $role): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeUploadImage');

        $this->postAs($this->authenticatedUser($role), 'image', $this->thumbnailPayload())->assertStatus(403);
    }

    public static function directorAndManager(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    // ══════════════════════════════════════════════════════
    //  POST /read — vinheta de courses e tenants
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_lets_a_student_read_the_video_intro_of_a_course(): void
    {
        $course = Course::factory()->create();
        $this->mockService()
            ->shouldReceive('validateBeforeReadBlob')
            ->once()
            ->andReturn($this->sasResponse("courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4"));

        $response = $this->postAs($this->authenticatedUser(RoleNames::STUDENT->value), 'read', [
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => $course->id,
            'input_alias' => 'video_intro',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure(['data' => ['responseUrl', 'blobPath', 'expiresAt']]);
    }

    #[Test]
    public function it_lets_a_student_read_the_video_intro_of_a_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $this->mockService()
            ->shouldReceive('validateBeforeReadBlob')
            ->once()
            ->andReturn($this->sasResponse("tenants/{$tenant->id}/video_intro_2026-01-01-10-00-00.mp4"));

        $this->postAs($this->authenticatedUser(RoleNames::STUDENT->value), 'read', [
            'origin'      => AzureBlobOriginRequest::TENANT->value,
            'origin_id'   => $tenant->id,
            'input_alias' => 'video_intro',
        ])->assertSuccessful();
    }

    // ══════════════════════════════════════════════════════
    //  POST /delete — courses
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_lets_a_trainer_delete_the_media_of_the_course_they_instruct(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course  = Course::factory()->create(['instructor_id' => $trainer->id]);
        $this->mockService()
            ->shouldReceive('validateBeforeDeleteBlob')
            ->twice()
            ->andReturn($this->sasResponse("courses/{$course->id}/thumbnail_2026-01-01-10-00-00.png"));

        foreach (['thumbnail', 'video_intro'] as $alias) {
            $this->postAs($trainer, 'delete', [
                'origin'      => AzureBlobOriginRequest::COURSE->value,
                'origin_id'   => $course->id,
                'input_alias' => $alias,
            ])->assertSuccessful();
        }
    }

    #[Test]
    public function it_denies_a_trainer_deleting_the_media_of_a_course_they_do_not_instruct(): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeDeleteBlob');

        $this->postAs($this->authenticatedUser(RoleNames::TRAINER->value), 'delete', [
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => Course::factory()->create()->id,
            'input_alias' => 'thumbnail',
        ])->assertStatus(403);
    }

    #[Test]
    public function it_denies_a_student_deleting_the_media_of_a_course(): void
    {
        $this->mockService()->shouldNotReceive('validateBeforeDeleteBlob');

        $this->postAs($this->authenticatedUser(RoleNames::STUDENT->value), 'delete', [
            'origin'      => AzureBlobOriginRequest::COURSE->value,
            'origin_id'   => Course::factory()->create()->id,
            'input_alias' => 'thumbnail',
        ])->assertStatus(403);
    }

    // ══════════════════════════════════════════════════════

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }
}
