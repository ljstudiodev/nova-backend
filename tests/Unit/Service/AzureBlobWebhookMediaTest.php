<?php

namespace Service;

use App\Actions\Implementation\AzureActions\AzureBlobSubjectParserAction;
use App\Enums\AzureBlobEventType;
use App\Models\Course;
use App\Models\Tenant;
use App\Repositories\Implementation\AzureWebhookRepository;
use App\Services\Implementation\Azure\AzureBlobWebhookService;
use App\Validators\Azure\AzureBlobEventTypeValidator;
use App\Validators\Azure\AzureBlobWebhookDataValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Webhook do Azure (Event Grid) -> colunas de courses (thumbnail_path, video_path)
 * e tenants (icon, video_path), usando o repositório real.
 */
class AzureBlobWebhookMediaTest extends TestCase
{
    private const PRIVATE_CONTAINER = 'test-container';
    private const PUBLIC_CONTAINER  = 'test-container-public';
    private const MAX_CONTENT_LENGTH = 1610612736;

    private AzureBlobWebhookService $service;
    private AzureBlobSubjectParserAction $parser;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure.container'        => self::PRIVATE_CONTAINER,
            'filesystems.disks.azure_public.container' => self::PUBLIC_CONTAINER,
        ]);

        $this->parser  = new AzureBlobSubjectParserAction();
        $this->service = new AzureBlobWebhookService(
            new AzureWebhookRepository(),
            new AzureBlobWebhookDataValidator(),
            new AzureBlobEventTypeValidator()
        );
    }

    private function subject(string $container, string $blobPath): string
    {
        return "/blobServices/default/containers/{$container}/blobs/{$blobPath}";
    }

    private function handle(
        string $eventType,
        string $subject,
        string $contentType,
        int $contentLength = 204800
    ): void {
        $dto = $this->parser->execute([
            'eventType' => $eventType,
            'subject'   => $subject,
            'data'      => ['contentType' => $contentType, 'contentLength' => $contentLength],
        ]);

        $this->service->handler($dto);
    }

    // ══════════════════════════════════════════════════════
    //  courses
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_stores_the_course_thumbnail_path_when_the_blob_is_created(): void
    {
        $course  = Course::factory()->create();
        $subject = $this->subject(self::PUBLIC_CONTAINER, "courses/{$course->id}/thumbnail_2026-01-01-10-00-00.png");

        $this->handle(AzureBlobEventType::BLOB_CREATED->value, $subject, 'image/png');

        $this->assertSame($subject, $course->fresh()->thumbnail_path);
        $this->assertNull($course->fresh()->video_path);
    }

    #[Test]
    public function it_stores_the_course_video_intro_in_the_video_path_column(): void
    {
        $course  = Course::factory()->create();
        $subject = $this->subject(self::PRIVATE_CONTAINER, "courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4");

        $this->handle(AzureBlobEventType::BLOB_CREATED->value, $subject, 'video/mp4');

        $this->assertSame($subject, $course->fresh()->video_path);
        $this->assertNull($course->fresh()->thumbnail_path);
    }

    #[Test]
    public function it_replaces_the_previous_course_thumbnail_when_a_new_blob_is_created(): void
    {
        $course = Course::factory()->create();
        $first  = $this->subject(self::PUBLIC_CONTAINER, "courses/{$course->id}/thumbnail_2026-01-01-10-00-00.png");
        $second = $this->subject(self::PUBLIC_CONTAINER, "courses/{$course->id}/thumbnail_2026-02-02-10-00-00.png");

        $this->handle(AzureBlobEventType::BLOB_CREATED->value, $first, 'image/png');
        $this->handle(AzureBlobEventType::BLOB_CREATED->value, $second, 'image/png');

        $this->assertSame($second, $course->fresh()->thumbnail_path);
    }

    #[Test]
    #[DataProvider('courseMedia')]
    public function it_clears_the_course_column_when_the_blob_is_deleted(string $column, string $container, string $file, string $contentType): void
    {
        $course  = Course::factory()->create();
        $subject = $this->subject($container, "courses/{$course->id}/{$file}");
        $course->update([$column => $subject]);

        $this->handle(AzureBlobEventType::BLOB_DELETED->value, $subject, $contentType);

        $this->assertNull($course->fresh()->{$column});
    }

    public static function courseMedia(): array
    {
        return [
            'thumbnail'   => ['thumbnail_path', self::PUBLIC_CONTAINER, 'thumbnail_2026-01-01-10-00-00.png', 'image/png'],
            'video_intro' => ['video_path', self::PRIVATE_CONTAINER, 'video_intro_2026-01-01-10-00-00.mp4', 'video/mp4'],
        ];
    }

    #[Test]
    public function it_ignores_the_delete_event_of_a_soft_deleted_course(): void
    {
        $course  = Course::factory()->create();
        $subject = $this->subject(self::PUBLIC_CONTAINER, "courses/{$course->id}/thumbnail_2026-01-01-10-00-00.png");
        $course->update(['thumbnail_path' => $subject]);
        $course->delete();

        // o registro não é mais encontrado (soft delete): o evento é ignorado sem erro
        $this->handle(AzureBlobEventType::BLOB_DELETED->value, $subject, 'image/png');

        $this->assertNull(Course::find($course->id));
        $this->assertSame($subject, Course::withTrashed()->find($course->id)->thumbnail_path);
    }

    #[Test]
    #[DataProvider('aliasesWithoutCourseColumn')]
    public function it_rejects_an_alias_that_is_not_a_course_column(string $file): void
    {
        $course = Course::factory()->create();

        $this->expectException(ValidationException::class);

        $this->handle(
            AzureBlobEventType::BLOB_CREATED->value,
            $this->subject(self::PUBLIC_CONTAINER, "courses/{$course->id}/{$file}"),
            'image/png'
        );
    }

    public static function aliasesWithoutCourseColumn(): array
    {
        return [
            'logo' => ['logo_2026-01-01-10-00-00.png'],
            'icon' => ['icon_2026-01-01-10-00-00.png'],
        ];
    }

    // ══════════════════════════════════════════════════════
    //  tenants
    // ══════════════════════════════════════════════════════

    #[Test]
    #[DataProvider('icoContentTypes')]
    public function it_stores_the_tenant_icon_for_both_ico_content_types(string $contentType): void
    {
        $tenant  = Tenant::factory()->create(['icon' => null]);
        $subject = $this->subject(self::PUBLIC_CONTAINER, "tenants/{$tenant->id}/icon_2026-01-01-10-00-00.ico");

        $this->handle(AzureBlobEventType::BLOB_CREATED->value, $subject, $contentType);

        $this->assertSame($subject, $tenant->fresh()->icon);
    }

    public static function icoContentTypes(): array
    {
        return [
            'image/x-icon'             => ['image/x-icon'],
            'image/vnd.microsoft.icon' => ['image/vnd.microsoft.icon'],
        ];
    }

    #[Test]
    public function it_stores_the_tenant_video_intro_in_the_video_path_column(): void
    {
        $tenant  = Tenant::factory()->create();
        $subject = $this->subject(self::PRIVATE_CONTAINER, "tenants/{$tenant->id}/video_intro_2026-01-01-10-00-00.mp4");

        $this->handle(AzureBlobEventType::BLOB_CREATED->value, $subject, 'video/mp4');

        $this->assertSame($subject, $tenant->fresh()->video_path);
    }

    #[Test]
    public function it_clears_the_tenant_video_path_when_the_video_intro_is_deleted(): void
    {
        $tenant  = Tenant::factory()->create();
        $subject = $this->subject(self::PRIVATE_CONTAINER, "tenants/{$tenant->id}/video_intro_2026-01-01-10-00-00.mp4");
        $tenant->update(['video_path' => $subject]);

        $this->handle(AzureBlobEventType::BLOB_DELETED->value, $subject, 'video/mp4');

        $this->assertNull($tenant->fresh()->video_path);
    }

    // ══════════════════════════════════════════════════════
    //  Limite de tamanho e content type
    // ══════════════════════════════════════════════════════

    #[Test]
    public function it_accepts_a_video_exactly_at_the_content_length_limit(): void
    {
        $course  = Course::factory()->create();
        $subject = $this->subject(self::PRIVATE_CONTAINER, "courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4");

        $this->handle(AzureBlobEventType::BLOB_CREATED->value, $subject, 'video/mp4', self::MAX_CONTENT_LENGTH);

        $this->assertSame($subject, $course->fresh()->video_path);
    }

    #[Test]
    public function it_rejects_a_video_above_the_content_length_limit_without_touching_the_course(): void
    {
        $course  = Course::factory()->create();
        $subject = $this->subject(self::PRIVATE_CONTAINER, "courses/{$course->id}/video_intro_2026-01-01-10-00-00.mp4");

        try {
            $this->handle(AzureBlobEventType::BLOB_CREATED->value, $subject, 'video/mp4', self::MAX_CONTENT_LENGTH + 1);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('contentLength', $e->errors());
        }

        $this->assertNull($course->fresh()->video_path);
    }

    #[Test]
    public function it_rejects_a_content_type_that_is_not_allowed(): void
    {
        $course = Course::factory()->create();

        $this->expectException(ValidationException::class);

        $this->handle(
            AzureBlobEventType::BLOB_CREATED->value,
            $this->subject(self::PUBLIC_CONTAINER, "courses/{$course->id}/thumbnail_2026-01-01-10-00-00.gif"),
            'image/gif'
        );
    }
}
