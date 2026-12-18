<?php

namespace Controller;

use App\DTO\Repository\Course\CoursesByUserPreferencesRepositoryDTO;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Preference;
use App\Models\Training;
use App\Repositories\Contracts\Course\CoursesByUserPreferenceRepositoryInterface;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MakesGlobalUsers;
use Tests\TestCase;

class CourseLessonsCountTest extends TestCase
{
    use MakesGlobalUsers;

    private const HEADERS = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];

    /** @param int[] $lessonsPerNode */
    private function courseWithNodes(array $lessonsPerNode, array $attributes = []): Course
    {
        $course = Course::factory()->create($attributes);

        foreach ($lessonsPerNode as $lessons) {
            $node = Node::factory()->create(['course_id' => $course->id]);
            Lesson::factory()->count($lessons)->create(['node_id' => $node->id]);
        }

        return $course;
    }

    private function countsById(array $data): array
    {
        return array_column($data, 'lessons_count', 'id');
    }

    // ---------------------------------------------------------------- GET /courses/list

    #[Test]
    public function list_returns_the_lessons_count_of_each_course(): void
    {
        $user = $this->authenticatedUser();
        $empty = Course::factory()->create();
        $withNodeWithoutLessons = $this->courseWithNodes([0]);
        $single = $this->courseWithNodes([1]);
        $several = $this->courseWithNodes([2, 3, 4]);

        $response = $this->actingAs($user)->getJson('/api/courses/list', self::HEADERS);

        $response->assertOk();
        $counts = $this->countsById($response->json('data'));
        $this->assertSame(0, $counts[$empty->id]);
        $this->assertSame(0, $counts[$withNodeWithoutLessons->id]);
        $this->assertSame(1, $counts[$single->id]);
        $this->assertSame(9, $counts[$several->id]);
    }

    #[Test]
    public function list_ignores_soft_deleted_lessons_and_nodes(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->courseWithNodes([3, 2, 4]);

        $course->lessons()->first()->delete();
        $course->nodes()->orderBy('id')->skip(1)->first()->delete();

        $response = $this->actingAs($user)->getJson('/api/courses/list', self::HEADERS);

        $this->assertSame(2 + 4, $this->countsById($response->json('data'))[$course->id]);
    }

    #[Test]
    public function list_does_not_count_lessons_of_other_courses(): void
    {
        $user = $this->authenticatedUser();
        $a = $this->courseWithNodes([2]);
        $b = $this->courseWithNodes([5]);

        $counts = $this->countsById(
            $this->actingAs($user)->getJson('/api/courses/list', self::HEADERS)->json('data')
        );

        $this->assertSame(2, $counts[$a->id]);
        $this->assertSame(5, $counts[$b->id]);
    }

    #[Test]
    public function list_query_count_does_not_grow_with_the_number_of_courses(): void
    {
        $user = $this->authenticatedUser();
        $dependency = $this->courseWithNodes([1]);

        // Tenant::getDefaultTenant() is called once per related user by UserNestedResource,
        // an N+1 unrelated to lessons_count, so those queries are left out of the comparison.
        $queriesFor = function () use ($user): array {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($user)->getJson('/api/courses/list', self::HEADERS)->assertOk();
            $queries = array_column(DB::getQueryLog(), 'query');
            DB::disableQueryLog();

            return array_values(array_filter($queries, fn ($sql) => !str_contains($sql, 'from "tenants"')));
        };

        foreach (range(1, 3) as $i) {
            $this->courseWithNodes([2, 1], ['course_dependency_id' => $dependency->id]);
        }
        $queriesFor(); // warms up the permission cache, whose queries only run on the first request
        $few = $queriesFor();

        foreach (range(1, 6) as $i) {
            $this->courseWithNodes([3, 2, 1], ['course_dependency_id' => $dependency->id]);
        }
        $many = $queriesFor();

        $lessonQueries = fn (array $queries) => count(array_filter($queries, fn ($sql) => str_contains($sql, '"lessons"')));

        $this->assertSame(1, $lessonQueries($few), 'lessons must be counted in the courses query itself');
        $this->assertSame(1, $lessonQueries($many));
        $this->assertSame(count($few), count($many), 'Query count grew with the number of courses');
    }

    // ---------------------------------------------------------------- GET /courses/{id}

    #[Test]
    public function show_returns_the_lessons_count(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->courseWithNodes([2, 3]);

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $response->assertJsonPath('data.lessons_count', 5);
    }

    #[Test]
    public function show_returns_zero_for_a_course_without_lessons(): void
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS)
            ->assertOk()
            ->assertJsonPath('data.lessons_count', 0);
    }

    #[Test]
    public function show_omits_the_lessons_count_of_the_dependency(): void
    {
        $user = $this->authenticatedUser();
        $dependency = $this->courseWithNodes([2]);
        $course = $this->courseWithNodes([1], ['course_dependency_id' => $dependency->id]);

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $this->assertSame($dependency->id, $response->json('data.dependency.id'));
        $this->assertArrayNotHasKey('lessons_count', $response->json('data.dependency'));
    }

    // ---------------------------------------------------------------- PUT /courses/{id}

    #[Test]
    public function update_returns_the_lessons_count(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->courseWithNodes([4, 1]);

        $this->actingAs($user)
            ->patchJson("/api/courses/{$course->id}", ['name' => 'Renamed ' . uniqid()], self::HEADERS)
            ->assertOk()
            ->assertJsonPath('data.lessons_count', 5);
    }

    // ---------------------------------------------------------------- POST /courses/create

    #[Test]
    public function create_returns_a_zero_lessons_count(): void
    {
        $user = $this->authenticatedUser();
        $training = Training::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/courses/create', [
            'name' => 'New course ' . uniqid(),
            'training_id' => $training->id,
            'instructor_id' => $user->id,
            'supervisor_id' => $user->id,
            'price' => 1000,
            'workload' => 10,
        ], self::HEADERS);

        $response->assertSuccessful();
        $response->assertJsonPath('data.lessons_count', 0);
    }

    // ---------------------------------------------------------------- GET /public/courses

    #[Test]
    public function public_list_and_show_return_the_lessons_count(): void
    {
        $this->makeUsersGlobalByDefault();
        $course = $this->courseWithNodes([2, 2, 1]);
        $headers = ['Accept' => 'application/json'];

        $list = $this->getJson('/api/public/courses/list', $headers);
        $show = $this->getJson("/api/public/courses/{$course->id}", $headers);

        $this->assertSame(5, $this->countsById($list->json('data'))[$course->id]);
        $show->assertOk()->assertJsonPath('data.lessons_count', 5);
    }

    // ---------------------------------------------------------------- CoursesByUserPreferenceRepository

    #[Test]
    public function by_user_preferences_repository_loads_the_lessons_count(): void
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);
        $preference = Preference::factory()->create(['user_id' => $user->id, 'entity_id' => $entity->id]);
        $course = $this->courseWithNodes([3, 2], ['training_id' => $training->id]);

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'preferences' => collect([$preference]),
        ]);

        $courses = app(CoursesByUserPreferenceRepositoryInterface::class)->getCourses($dto);

        $this->assertSame(5, $courses->firstWhere('id', $course->id)->lessons_count);
    }
}
