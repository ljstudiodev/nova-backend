<?php

namespace Resource;

use App\Http\Resources\PublicCourseNestedResource;
use App\Http\Resources\PublicCourseResource;
use App\Http\Resources\PublicLessonResource;
use App\Http\Resources\PublicNodeResource;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\Node;
use Illuminate\Http\Resources\Json\JsonResource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MakesGlobalUsers;
use Tests\TestCase;

class PublicCourseResourcesTest extends TestCase
{
    use MakesGlobalUsers;

    private const PUBLIC_BASE = 'https://testaccount.blob.core.windows.net/test-container-public/';

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeUsersGlobalByDefault();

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

    // ---------------------------------------------------------------- PublicLessonResource

    #[Test]
    public function lesson_resource_exposes_only_public_fields(): void
    {
        $lesson = Lesson::factory()->create();

        $json = $this->render(new PublicLessonResource($lesson));

        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'order', 'thumbnail_path', 'created_at', 'updated_at'],
            array_keys($json)
        );
        $this->assertSame($lesson->id, $json['id']);
        $this->assertSame($lesson->name, $json['name']);
        $this->assertSame($lesson->order, $json['order']);
    }

    #[Test]
    public function lesson_resource_never_exposes_the_video(): void
    {
        $lesson = Lesson::factory()->create(['video_path' => 'https://private.example.com/video.mp4']);

        $json = $this->render(new PublicLessonResource($lesson));

        $this->assertArrayNotHasKey('video_path', $json);
        $this->assertStringNotContainsString('private.example.com', json_encode($json));
    }

    #[Test]
    public function lesson_resource_builds_the_public_thumbnail_url_from_the_stored_subject(): void
    {
        $lesson = Lesson::factory()->create([
            'thumbnail_path' => $this->subject('test-container-public', 'lessons/1/thumbnail_2026-01-01-10-00-00.png'),
        ]);

        $json = $this->render(new PublicLessonResource($lesson));

        $this->assertSame(self::PUBLIC_BASE . 'lessons/1/thumbnail_2026-01-01-10-00-00.png', $json['thumbnail_path']);
    }

    #[Test]
    public function lesson_resource_returns_null_thumbnail_when_it_is_not_in_the_public_container(): void
    {
        $lesson = Lesson::factory()->create([
            'thumbnail_path' => $this->subject('test-container', 'lessons/1/thumbnail.png'),
        ]);

        $this->assertNull($this->render(new PublicLessonResource($lesson))['thumbnail_path']);
    }

    #[Test]
    public function lesson_resource_returns_null_thumbnail_when_empty(): void
    {
        $lesson = Lesson::factory()->create(['thumbnail_path' => null]);

        $this->assertNull($this->render(new PublicLessonResource($lesson))['thumbnail_path']);
    }

    #[Test]
    public function lesson_resource_formats_the_dates(): void
    {
        $lesson = Lesson::factory()->create();

        $json = $this->render(new PublicLessonResource($lesson));

        $this->assertSame($lesson->created_at->format('d/m/Y H:i:s'), $json['created_at']);
        $this->assertSame($lesson->updated_at->format('d/m/Y H:i:s'), $json['updated_at']);
    }

    // ---------------------------------------------------------------- PublicNodeResource

    #[Test]
    public function node_resource_exposes_only_public_fields(): void
    {
        $node = Node::factory()->create();

        $json = $this->render(new PublicNodeResource($node));

        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'order', 'exam', 'lessons', 'created_at', 'updated_at'],
            array_keys($json)
        );
        $this->assertSame($node->id, $json['id']);
        $this->assertSame($node->name, $json['name']);
    }

    #[Test]
    public function node_resource_exposes_the_exam_name_when_the_exam_is_active(): void
    {
        $withExam = Node::factory()->create();
        $exam = Exam::factory()->create(['node_id' => $withExam->id, 'course_id' => null, 'is_active' => true]);

        $json = $this->render(new PublicNodeResource($withExam->fresh()));

        $this->assertSame($exam->name, $json['exam']);
        $this->assertStringNotContainsString((string) $exam->description, json_encode($json));
    }

    #[Test]
    public function node_resource_has_null_exam_when_the_node_has_none(): void
    {
        $withoutExam = Node::factory()->create();

        $this->assertNull($this->render(new PublicNodeResource($withoutExam))['exam']);
    }

    #[Test]
    public function node_resource_hides_the_name_of_an_inactive_exam(): void
    {
        $node = Node::factory()->create();
        Exam::factory()->create(['node_id' => $node->id, 'course_id' => null, 'is_active' => false]);

        $this->assertNull($this->render(new PublicNodeResource($node->fresh()))['exam']);
    }

    #[Test]
    public function node_resource_has_empty_lessons_when_the_node_has_none(): void
    {
        $node = Node::factory()->create();

        $this->assertSame([], $this->render(new PublicNodeResource($node))['lessons']);
    }

    #[Test]
    public function node_resource_renders_its_lessons_with_the_public_shape(): void
    {
        $node = Node::factory()->create();
        $lesson = Lesson::factory()->create(['node_id' => $node->id, 'video_path' => 'https://private.example.com/video.mp4']);

        $json = $this->render(new PublicNodeResource($node->fresh()));

        $this->assertCount(1, $json['lessons']);
        $this->assertSame($lesson->id, $json['lessons'][0]['id']);
        $this->assertArrayNotHasKey('video_path', $json['lessons'][0]);
        $this->assertStringNotContainsString('private.example.com', json_encode($json));
    }

    #[Test]
    public function node_resource_renders_all_of_its_lessons(): void
    {
        $node = Node::factory()->create();
        Lesson::factory()->count(3)->create(['node_id' => $node->id]);

        $json = $this->render(new PublicNodeResource($node->fresh()));

        $this->assertCount(3, $json['lessons']);
    }

    // ---------------------------------------------------------------- PublicCourseNestedResource

    #[Test]
    public function course_nested_resource_exposes_only_public_fields(): void
    {
        $course = Course::factory()->create();

        $json = $this->render(new PublicCourseNestedResource($course));

        $this->assertEqualsCanonicalizing([
            'id', 'name', 'price', 'workload', 'thumbnail_path', 'video_path', 'certificate_validity_months',
            'training', 'entity', 'exam', 'created_by_name', 'instructor_name', 'supervisor_name',
            'created_at', 'updated_at',
        ], array_keys($json));
    }

    // ---------------------------------------------------------------- workload / thumbnail / video (course resources)

    public static function publicCourseResources(): array
    {
        return [
            'PublicCourseResource' => [PublicCourseResource::class],
            'PublicCourseNestedResource' => [PublicCourseNestedResource::class],
        ];
    }

    #[Test]
    #[DataProvider('publicCourseResources')]
    public function course_resources_expose_the_workload_the_public_thumbnail_and_the_raw_video_path(string $resource): void
    {
        $video = $this->subject('test-container', 'courses/1/video_2026-01-01-10-00-00.mp4');
        $course = Course::factory()->create([
            'workload' => 40,
            'video_path' => $video,
            'thumbnail_path' => $this->subject('test-container-public', 'courses/1/thumbnail_2026-01-01-10-00-00.png'),
        ]);

        $json = $this->render(new $resource($course));

        $this->assertSame(40, $json['workload']);
        $this->assertSame(self::PUBLIC_BASE . 'courses/1/thumbnail_2026-01-01-10-00-00.png', $json['thumbnail_path']);
        $this->assertSame($video, $json['video_path']);
    }

    #[Test]
    #[DataProvider('publicCourseResources')]
    public function course_resources_return_null_when_there_is_no_thumbnail_or_video(string $resource): void
    {
        $course = Course::factory()->create(['thumbnail_path' => null, 'video_path' => null]);

        $json = $this->render(new $resource($course));

        $this->assertNull($json['thumbnail_path']);
        $this->assertNull($json['video_path']);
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
    #[DataProvider('publicCourseResources')]
    public function course_resources_return_null_for_a_thumbnail_outside_the_public_container(string $resource): void
    {
        foreach (self::foreignStoredValues() as [$stored]) {
            $course = Course::factory()->create(['thumbnail_path' => $stored]);

            $this->assertNull($this->render(new $resource($course))['thumbnail_path'], $stored);
        }
    }

    #[Test]
    public function course_nested_resource_exposes_the_training_name_instead_of_the_object(): void
    {
        $course = Course::factory()->create();

        $json = $this->render(new PublicCourseNestedResource($course));

        $this->assertSame($course->training->name, $json['training']);
    }

    #[Test]
    public function course_nested_resource_has_null_training_when_the_relation_is_missing(): void
    {
        $course = Course::factory()->create();
        $course->setRelation('training', null);

        $this->assertNull($this->render(new PublicCourseNestedResource($course))['training']);
    }

    #[Test]
    public function course_nested_resource_exposes_only_the_names_of_the_related_users(): void
    {
        $course = Course::factory()->create();

        $json = $this->render(new PublicCourseNestedResource($course));

        $this->assertSame($course->instructor->name, $json['instructor_name']);
        $this->assertSame($course->supervisor->name, $json['supervisor_name']);
        $this->assertSame($course->created_by_user->name, $json['created_by_name']);
        $this->assertStringNotContainsString($course->instructor->email, json_encode($json));
    }

    #[Test]
    public function course_nested_resource_exposes_the_exam_name_when_the_exam_is_active(): void
    {
        $withExam = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $withExam->id, 'node_id' => null, 'is_active' => true]);

        $this->assertSame($exam->name, $this->render(new PublicCourseNestedResource($withExam->fresh()))['exam']);
    }

    #[Test]
    public function course_nested_resource_has_null_exam_when_the_course_has_none(): void
    {
        $withoutExam = Course::factory()->create();

        $this->assertNull($this->render(new PublicCourseNestedResource($withoutExam))['exam']);
    }

    #[Test]
    public function course_nested_resource_hides_the_name_of_an_inactive_exam(): void
    {
        $course = Course::factory()->create();
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => false]);

        $this->assertNull($this->render(new PublicCourseNestedResource($course->fresh()))['exam']);
    }

    #[Test]
    public function course_nested_resource_exposes_the_entity_name(): void
    {
        $course = Course::factory()->create();

        $this->assertSame($course->training->entity->name, $this->render(new PublicCourseNestedResource($course))['entity']);
    }

    #[Test]
    public function course_nested_resource_has_null_entity_when_the_training_is_missing(): void
    {
        $course = Course::factory()->create();
        $course->setRelation('training', null);

        $this->assertNull($this->render(new PublicCourseNestedResource($course))['entity']);
    }

    // ---------------------------------------------------------------- PublicCourseResource

    #[Test]
    public function course_resource_exposes_the_training_and_entity_names_and_a_null_exam(): void
    {
        $course = Course::factory()->create();

        $json = $this->render(new PublicCourseResource($course));

        $this->assertSame($course->training->name, $json['training']);
        $this->assertSame($course->training->entity->name, $json['entity']);
        $this->assertNull($json['exam']);
    }

    #[Test]
    public function course_resource_has_null_entity_when_the_training_is_missing(): void
    {
        $course = Course::factory()->create();
        $course->setRelation('training', null);

        $this->assertNull($this->render(new PublicCourseResource($course))['entity']);
    }

    #[Test]
    public function course_resource_exposes_the_exam_name_when_the_course_has_one(): void
    {
        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => true]);

        $json = $this->render(new PublicCourseResource($course->fresh()));

        $this->assertSame($exam->name, $json['exam']);
        $this->assertStringNotContainsString((string) $exam->description, json_encode($json));
    }

    #[Test]
    public function course_resource_does_not_use_a_node_exam_as_the_course_exam(): void
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $nodeExam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => $node->id, 'is_active' => true]);

        $json = $this->render(new PublicCourseResource($course->fresh()));

        $this->assertNull($json['exam']);
        $this->assertSame($nodeExam->name, $json['nodes'][0]['exam']);
    }

    #[Test]
    public function course_resource_hides_the_name_of_an_inactive_node_exam(): void
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        Exam::factory()->create(['course_id' => null, 'node_id' => $node->id, 'is_active' => false]);

        $json = $this->render(new PublicCourseResource($course->fresh()));

        $this->assertNull($json['nodes'][0]['exam']);
    }

    #[Test]
    public function course_resource_hides_the_name_of_an_inactive_dependency_exam(): void
    {
        $dependency = Course::factory()->create();
        Exam::factory()->create(['course_id' => $dependency->id, 'node_id' => null, 'is_active' => false]);
        $course = Course::factory()->create(['course_dependency_id' => $dependency->id]);

        $json = $this->render(new PublicCourseResource($course->fresh()));

        $this->assertNull($json['dependency']['exam']);
    }

    #[Test]
    public function course_resource_has_null_dependency_when_the_course_has_none(): void
    {
        $course = Course::factory()->create(['course_dependency_id' => null]);

        $this->assertNull($this->render(new PublicCourseResource($course))['dependency']);
    }

    #[Test]
    public function course_resource_renders_the_dependency_with_the_public_nested_shape(): void
    {
        $dependency = Course::factory()->create();
        $course = Course::factory()->create(['course_dependency_id' => $dependency->id]);

        $json = $this->render(new PublicCourseResource($course->fresh()));

        $this->assertSame($dependency->id, $json['dependency']['id']);
        $this->assertSame($dependency->training->name, $json['dependency']['training']);
        $this->assertArrayNotHasKey('lessons_count', $json['dependency']);
        $this->assertArrayNotHasKey('dependency', $json['dependency']);
    }

    #[Test]
    public function course_resource_renders_the_nodes_with_the_public_shape(): void
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);

        $json = $this->render(new PublicCourseResource($course->fresh()));

        $this->assertCount(1, $json['nodes']);
        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'order', 'exam', 'lessons', 'created_at', 'updated_at'],
            array_keys($json['nodes'][0])
        );
        $this->assertSame($node->id, $json['nodes'][0]['id']);
    }

    #[Test]
    public function course_resource_counts_the_lessons_of_all_nodes(): void
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        Lesson::factory()->count(4)->create(['node_id' => $node->id]);

        $json = $this->render(new PublicCourseResource($course->loadCount('lessons')));

        $this->assertSame(4, $json['lessons_count']);
    }

    #[Test]
    public function course_resource_never_exposes_private_data(): void
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        Lesson::factory()->create(['node_id' => $node->id, 'video_path' => 'https://private.example.com/video.mp4']);

        $encoded = json_encode($this->render(new PublicCourseResource($course->fresh())));

        $this->assertStringNotContainsString('private.example.com', $encoded);
        $this->assertStringNotContainsString($course->instructor->email, $encoded);
    }
}
