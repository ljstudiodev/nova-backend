<?php

namespace Resource;

use App\Http\Resources\EntityResource;
use App\Http\Resources\LessonResource;
use App\Http\Resources\Nested\CourseNestedResource;
use App\Http\Resources\Nested\EntityNestedResource;
use App\Http\Resources\Nested\LessonNestedResource;
use App\Http\Resources\Nested\TenantNestedResource;
use App\Http\Resources\NewsletterResource;
use App\Http\Resources\TenantResource;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\Newsletter;
use App\Models\Tenant;
use Illuminate\Http\Resources\Json\JsonResource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicBlobPathResourcesTest extends TestCase
{
    private const PUBLIC_BASE = 'https://testaccount.blob.core.windows.net/test-container-public/';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure.container' => 'test-container',
            'filesystems.disks.azure_public.name' => 'testaccount',
            'filesystems.disks.azure_public.container' => 'test-container-public',
        ]);
    }

    private function render(JsonResource $resource): array
    {
        return $resource->toResponse($this->app->make('request'))->getData(true)['data'];
    }

    private function subject(string $container, string $relative): string
    {
        return "/blobServices/default/containers/{$container}/blobs/{$relative}";
    }

    #[Test]
    public function entity_resource_builds_the_public_url_from_the_stored_subject(): void
    {
        $entity = Entity::factory()->create([
            'logo' => $this->subject('test-container-public', 'entities/1/logo_2026-01-01-10-00-00.png'),
        ]);

        $json = $this->render(new EntityResource($entity));

        $this->assertSame(self::PUBLIC_BASE . 'entities/1/logo_2026-01-01-10-00-00.png', $json['logo_path']);
    }

    #[Test]
    public function entity_resource_no_longer_exposes_the_raw_logo(): void
    {
        $entity = Entity::factory()->create();

        $json = $this->render(new EntityResource($entity));

        $this->assertArrayNotHasKey('logo', $json);
    }

    #[Test]
    public function entity_nested_resource_builds_the_public_url_and_hides_the_raw_logo(): void
    {
        $entity = Entity::factory()->create([
            'logo' => $this->subject('test-container-public', 'entities/2/logo_2026-01-01-10-00-00.png'),
        ]);

        $json = $this->render(new EntityNestedResource($entity));

        $this->assertSame(self::PUBLIC_BASE . 'entities/2/logo_2026-01-01-10-00-00.png', $json['logo_path']);
        $this->assertArrayNotHasKey('logo', $json);
    }

    #[Test]
    public function entity_resources_return_null_when_there_is_no_logo(): void
    {
        $entity = Entity::factory()->create(['logo' => null]);

        $this->assertNull($this->render(new EntityResource($entity))['logo_path']);
        $this->assertNull($this->render(new EntityNestedResource($entity))['logo_path']);
    }

    #[Test]
    public function entity_resource_returns_null_when_the_stored_value_is_from_another_container(): void
    {
        $entity = Entity::factory()->create([
            'logo' => $this->subject('test-container', 'entities/1/logo_2026-01-01-10-00-00.png'),
        ]);

        $this->assertNull($this->render(new EntityResource($entity))['logo_path']);
    }

    #[Test]
    public function entity_resource_returns_null_for_a_relative_value_without_the_container(): void
    {
        $entity = Entity::factory()->create(['logo' => 'logos/legacy.jpg']);

        $this->assertNull($this->render(new EntityResource($entity))['logo_path']);
    }

    #[Test]
    public function entity_resource_returns_null_for_a_full_url_without_the_blobs_segment(): void
    {
        $entity = Entity::factory()->create([
            'logo' => 'https://testaccount.blob.core.windows.net/test-container-public/blobs-not-used',
        ]);

        $this->assertNull($this->render(new EntityResource($entity))['logo_path']);
    }

    #[Test]
    public function tenant_resources_build_logo_and_icon_public_urls_and_hide_the_raw_columns(): void
    {
        $tenant = Tenant::factory()->create([
            'logo' => $this->subject('test-container-public', 'tenants/1/logo_2026-01-01-10-00-00.png'),
            'icon' => $this->subject('test-container-public', 'tenants/1/icon_2026-01-01-10-00-00.png'),
        ]);

        foreach ([new TenantResource($tenant), new TenantNestedResource($tenant)] as $resource) {
            $json = $this->render($resource);

            $this->assertSame(self::PUBLIC_BASE . 'tenants/1/logo_2026-01-01-10-00-00.png', $json['logo_path']);
            $this->assertSame(self::PUBLIC_BASE . 'tenants/1/icon_2026-01-01-10-00-00.png', $json['icon_path']);
            $this->assertArrayNotHasKey('logo', $json);
            $this->assertArrayNotHasKey('icon', $json);
        }
    }

    #[Test]
    public function tenant_resources_return_null_when_logo_and_icon_are_empty(): void
    {
        $tenant = Tenant::factory()->create(['logo' => null, 'icon' => null]);

        foreach ([new TenantResource($tenant), new TenantNestedResource($tenant)] as $resource) {
            $json = $this->render($resource);

            $this->assertNull($json['logo_path']);
            $this->assertNull($json['icon_path']);
        }
    }

    #[Test]
    public function lesson_nested_resource_builds_the_thumbnail_public_url_and_keeps_the_raw_video_path(): void
    {
        $video = $this->subject('test-container', 'lessons/1/video_2026-01-01-10-00-00.mp4');
        $lesson = Lesson::factory()->create([
            'video_path' => $video,
            'thumbnail_path' => $this->subject('test-container-public', 'lessons/1/thumbnail_2026-01-01-10-00-00.png'),
        ]);

        $json = $this->render(new LessonNestedResource($lesson));

        $this->assertSame(self::PUBLIC_BASE . 'lessons/1/thumbnail_2026-01-01-10-00-00.png', $json['thumbnail_path']);
        $this->assertSame($video, $json['video_path']);
    }

    #[Test]
    public function lesson_nested_resource_returns_null_when_there_is_no_thumbnail(): void
    {
        $lesson = Lesson::factory()->create(['thumbnail_path' => null]);

        $this->assertNull($this->render(new LessonNestedResource($lesson))['thumbnail_path']);
    }

    #[Test]
    public function course_nested_resource_builds_the_thumbnail_public_url_and_keeps_the_raw_video_path(): void
    {
        $video = $this->subject('test-container', 'courses/1/video_2026-01-01-10-00-00.mp4');
        $course = Course::factory()->create([
            'video_path' => $video,
            'thumbnail_path' => $this->subject('test-container-public', 'courses/1/thumbnail_2026-01-01-10-00-00.png'),
        ]);

        $json = $this->render(new CourseNestedResource($course));

        $this->assertSame(self::PUBLIC_BASE . 'courses/1/thumbnail_2026-01-01-10-00-00.png', $json['thumbnail_path']);
        $this->assertSame($video, $json['video_path']);
    }

    #[Test]
    public function course_nested_resource_returns_null_when_there_is_no_thumbnail_or_video(): void
    {
        $course = Course::factory()->create(['thumbnail_path' => null, 'video_path' => null]);

        $json = $this->render(new CourseNestedResource($course));

        $this->assertNull($json['thumbnail_path']);
        $this->assertNull($json['video_path']);
    }

    #[Test]
    #[DataProvider('foreignStoredValues')]
    public function course_nested_resource_returns_null_for_a_thumbnail_outside_the_public_container(string $stored): void
    {
        $course = Course::factory()->create(['thumbnail_path' => $stored]);

        $this->assertNull($this->render(new CourseNestedResource($course))['thumbnail_path']);
    }

    #[Test]
    public function newsletter_resource_builds_the_media_public_url(): void
    {
        $newsletter = Newsletter::factory()->create([
            'media_path' => $this->subject('test-container-public', 'newsletters/1/media_2026-01-01-10-00-00.png'),
        ]);

        $json = $this->render(new NewsletterResource($newsletter));

        $this->assertSame(self::PUBLIC_BASE . 'newsletters/1/media_2026-01-01-10-00-00.png', $json['media_path']);
    }

    #[Test]
    public function newsletter_resource_returns_null_when_there_is_no_media(): void
    {
        $newsletter = Newsletter::factory()->create(['media_path' => null]);

        $this->assertNull($this->render(new NewsletterResource($newsletter))['media_path']);
    }

    public static function foreignStoredValues(): array
    {
        return [
            'other container' => ['/blobServices/default/containers/test-container/blobs/x/file.png'],
            'relative value without container' => ['legacy/file.png'],
            'url without the blobs segment' => ['https://testaccount.blob.core.windows.net/test-container-public/not-a-subject'],
        ];
    }

    #[Test]
    #[DataProvider('foreignStoredValues')]
    public function entity_nested_resource_returns_null_for_a_value_outside_the_public_container(string $stored): void
    {
        $entity = Entity::factory()->create(['logo' => $stored]);

        $this->assertNull($this->render(new EntityNestedResource($entity))['logo_path']);
    }

    #[Test]
    #[DataProvider('foreignStoredValues')]
    public function tenant_resources_return_null_for_a_value_outside_the_public_container(string $stored): void
    {
        $tenant = Tenant::factory()->create(['logo' => $stored, 'icon' => $stored]);

        foreach ([new TenantResource($tenant), new TenantNestedResource($tenant)] as $resource) {
            $json = $this->render($resource);

            $this->assertNull($json['logo_path']);
            $this->assertNull($json['icon_path']);
        }
    }

    #[Test]
    #[DataProvider('foreignStoredValues')]
    public function lesson_resources_return_null_for_a_thumbnail_outside_the_public_container(string $stored): void
    {
        $lesson = Lesson::factory()->create(['thumbnail_path' => $stored]);

        $this->assertNull($this->render(new LessonNestedResource($lesson))['thumbnail_path']);
        $this->assertNull($this->render(new LessonResource($lesson))['thumbnail_path']);
    }

    #[Test]
    public function lesson_resource_builds_the_thumbnail_public_url_and_returns_null_without_thumbnail(): void
    {
        $lesson = Lesson::factory()->create([
            'thumbnail_path' => $this->subject('test-container-public', 'lessons/2/thumbnail_2026-01-01-10-00-00.png'),
        ]);
        $this->assertSame(
            self::PUBLIC_BASE . 'lessons/2/thumbnail_2026-01-01-10-00-00.png',
            $this->render(new LessonResource($lesson))['thumbnail_path']
        );

        $lesson->update(['thumbnail_path' => null]);
        $this->assertNull($this->render(new LessonResource($lesson->fresh()))['thumbnail_path']);
    }

    #[Test]
    #[DataProvider('foreignStoredValues')]
    public function newsletter_resource_returns_null_for_a_media_outside_the_public_container(string $stored): void
    {
        $newsletter = Newsletter::factory()->create(['media_path' => $stored]);

        $this->assertNull($this->render(new NewsletterResource($newsletter))['media_path']);
    }
}
