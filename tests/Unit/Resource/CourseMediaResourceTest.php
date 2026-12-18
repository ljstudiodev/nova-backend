<?php

namespace Resource;

use App\Http\Resources\CourseResource;
use App\Http\Resources\TenantResource;
use App\Models\Course;
use App\Models\Tenant;
use Illuminate\Http\Resources\Json\JsonResource;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseMediaResourceTest extends TestCase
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
    public function course_resource_builds_the_public_url_of_the_thumbnail(): void
    {
        $course = Course::factory()->create([
            'thumbnail_path' => $this->subject('test-container-public', 'courses/1/thumbnail_2026-01-01-10-00-00.png'),
        ]);

        $json = $this->render(new CourseResource($course));

        $this->assertSame(self::PUBLIC_BASE . 'courses/1/thumbnail_2026-01-01-10-00-00.png', $json['thumbnail_path']);
    }

    #[Test]
    public function course_resource_returns_the_stored_video_path_untouched(): void
    {
        $stored = $this->subject('test-container', 'courses/1/video_intro_2026-01-01-10-00-00.mp4');
        $course = Course::factory()->create(['video_path' => $stored]);

        $json = $this->render(new CourseResource($course));

        // o vídeo fica no container privado: é lido via /read (SAS), nunca por URL pública
        $this->assertSame($stored, $json['video_path']);
    }

    #[Test]
    public function course_resource_returns_null_media_when_nothing_was_uploaded(): void
    {
        $json = $this->render(new CourseResource(Course::factory()->create()));

        $this->assertNull($json['thumbnail_path']);
        $this->assertNull($json['video_path']);
    }

    #[Test]
    public function course_resource_returns_null_thumbnail_when_the_value_is_from_the_private_container(): void
    {
        $course = Course::factory()->create([
            'thumbnail_path' => $this->subject('test-container', 'courses/1/thumbnail_2026-01-01-10-00-00.png'),
        ]);

        $this->assertNull($this->render(new CourseResource($course))['thumbnail_path']);
    }

    #[Test]
    public function tenant_resource_exposes_the_video_path_and_the_public_icon(): void
    {
        $stored = $this->subject('test-container', 'tenants/1/video_intro_2026-01-01-10-00-00.mp4');
        $tenant = Tenant::factory()->create([
            'icon' => $this->subject('test-container-public', 'tenants/1/icon_2026-01-01-10-00-00.ico'),
            'video_path' => $stored,
        ]);

        $json = $this->render(new TenantResource($tenant));

        $this->assertSame($stored, $json['video_path']);
        $this->assertSame(self::PUBLIC_BASE . 'tenants/1/icon_2026-01-01-10-00-00.ico', $json['icon_path']);
    }
}
