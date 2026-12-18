<?php

namespace Resource;

use App\DTO\Response\MostAcquiredCoursesResponseDTO;
use App\DTO\Response\User\UserCoursesResponseDTO;
use App\DTO\Response\User\UserCoursesTrainingsResponseDTO;
use App\Http\Resources\MostAcquiredCoursesResource;
use App\Http\Resources\UserCourseResource;
use App\Http\Resources\UserCoursesTrainingResource;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseListThumbnailResourcesTest extends TestCase
{
    private const PUBLIC_BASE = 'https://testaccount.blob.core.windows.net/test-container-public/';
    private const STORED = '/blobServices/default/containers/test-container-public/blobs/courses/1/thumbnail.png';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.disks.azure_public.name' => 'testaccount',
            'filesystems.disks.azure_public.container' => 'test-container-public',
        ]);
    }

    #[Test]
    public function user_course_resource_exposes_the_public_thumbnail_url(): void
    {
        $dto = new UserCoursesResponseDTO(1, 2, null, 'Curso', 10, null, false, '2026-01-01 10:00:00', '2026-01-01 10:00:00', thumbnail_path: self::STORED);

        $json = (new UserCourseResource($dto))->toArray(request());

        $this->assertSame(self::PUBLIC_BASE . 'courses/1/thumbnail.png', $json['thumbnail_path']);
    }

    #[Test]
    public function user_course_resource_returns_null_without_thumbnail(): void
    {
        $dto = new UserCoursesResponseDTO(1, 2, null, 'Curso', 10, null, false, '2026-01-01 10:00:00', '2026-01-01 10:00:00');

        $json = (new UserCourseResource($dto))->toArray(request());

        $this->assertArrayHasKey('thumbnail_path', $json);
        $this->assertNull($json['thumbnail_path']);
    }

    #[Test]
    public function most_acquired_resource_exposes_the_public_thumbnail_url(): void
    {
        $with = new MostAcquiredCoursesResponseDTO(1, 'A', 3, self::STORED);
        $without = new MostAcquiredCoursesResponseDTO(2, 'B', 1);

        $this->assertSame(self::PUBLIC_BASE . 'courses/1/thumbnail.png', (new MostAcquiredCoursesResource($with))->toArray(request())['thumbnail_path']);
        $this->assertNull((new MostAcquiredCoursesResource($without))->toArray(request())['thumbnail_path']);
    }

    #[Test]
    public function user_courses_training_resource_exposes_the_thumbnail_per_course(): void
    {
        $items = [
            new UserCoursesTrainingsResponseDTO(1, 5, 'Trilha', 10, 'A', 100, self::STORED),
            new UserCoursesTrainingsResponseDTO(1, 5, 'Trilha', 11, 'B', 200),
        ];
        $paginator = new LengthAwarePaginator($items, 2, 10);

        $data = UserCoursesTrainingResource::collection($paginator)->toResponse(request())->getData(true)['data'];

        $this->assertSame(self::PUBLIC_BASE . 'courses/1/thumbnail.png', $data[0]['courses'][0]['thumbnail_path']);
        $this->assertNull($data[0]['courses'][1]['thumbnail_path']);
    }
}
