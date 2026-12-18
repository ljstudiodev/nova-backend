<?php

namespace Repository;

use App\Models\Node;
use App\Models\Exam;
use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\TimeRange;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\Tenant;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Implementation\Course\CourseRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseRepositoryTest extends TestCase
{
    private CourseRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(CourseRepository::class);
    }

    #[Test]
    public function it_creates_course()
    {
        $training = Training::factory()->create();
        $dependency = Course::factory()->create();
        $created_by = User::factory()->create();
        $instructor = User::factory()->create();
        $supervisor = User::factory()->create();

        $dto = CourseRepositoryDTO::fromArray([
            'name' => 'Test Course',
            'training_id' => $training->id,
            'course_dependency_id' => $dependency->id,
            'created_by' => $created_by->id,
            'instructor_id' => $instructor->id,
            'supervisor_id' => $supervisor->id,
            'price' => 111.11,
            'workload' => 40,
        ]);

        $course = $this->repository->create($dto);

        $this->assertInstanceOf(Course::class, $course);
        $this->assertEquals($dto->name, $course->name);
        $this->assertEquals($dto->training_id, $course->training_id);
        $this->assertDatabaseHas('courses', ['name' => $dto->name]);
    }

    #[Test]
    public function it_creates_course_with_is_active_false_by_default_when_not_provided()
    {
        $training = Training::factory()->create();
        $created_by = User::factory()->create();
        $instructor = User::factory()->create();
        $supervisor = User::factory()->create();

        $dto = CourseRepositoryDTO::fromArray([
            'name' => 'Course Without Is Active',
            'training_id' => $training->id,
            'created_by' => $created_by->id,
            'instructor_id' => $instructor->id,
            'supervisor_id' => $supervisor->id,
            'price' => 100,
            'workload' => 40,
        ]);

        // is_active não vem no DTO (null) — o repository precisa aplicar um default
        // seguro em vez de gravar NULL numa coluna NOT NULL.
        $course = $this->repository->create($dto);

        $this->assertFalse($course->is_active);
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'is_active' => false,
        ]);
    }

    #[Test]
    public function it_creates_course_with_explicit_is_active_true()
    {
        $training = Training::factory()->create();
        $created_by = User::factory()->create();
        $instructor = User::factory()->create();
        $supervisor = User::factory()->create();

        $dto = CourseRepositoryDTO::fromArray([
            'name' => 'Course With Is Active True',
            'training_id' => $training->id,
            'created_by' => $created_by->id,
            'instructor_id' => $instructor->id,
            'supervisor_id' => $supervisor->id,
            'price' => 100,
            'workload' => 40,
            'is_active' => true,
        ]);

        $course = $this->repository->create($dto);

        $this->assertTrue($course->is_active);
    }

    #[Test]
    public function it_gets_courses_by_name()
    {
        Course::factory()->create(['name' => 'Alpha Course']);
        Course::factory()->create(['name' => 'Beta Course']);
        Course::factory()->create(['name' => 'Gamma Course']);

        $dto = CourseRepositoryDTO::fromArray([
            'name' => 'Alpha Course',
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
    }

    #[Test]
    public function it_gets_most_acquired_courses(){
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();
        $course4 = Course::factory()->create();

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $user1->courses()->attach($course1->id, ['created_at' => now()->startOfMonth()]);
        $user1->courses()->attach($course3->id, ['created_at' => now()->startOfMonth()]);
        $user1->courses()->attach($course4->id, ['created_at' => now()->addYear()]);
        $user1->courses()->attach($course2->id, ['created_at' => now()->startOfMonth()]);

        $user2->courses()->attach($course1->id, ['created_at' => now()->startOfMonth()]);
        $user2->courses()->attach($course2->id, ['created_at' => now()->startOfMonth()]);

        $user3->courses()->attach($course1->id, ['created_at' => now()->startOfMonth()]);

        $dto = CourseRepositoryDTO::fromArray([
            'perPage' => 5,
            'time_range' => TimeRange::MONTHLY,
        ]);

        $response = $this->repository->getMostAcquiredCourses($dto);

        $items = $response->items();

        $this->assertCount(3, $items);

        $this->assertEquals($course1->id, $items[0]->id);
        $this->assertEquals(3, $items[0]->courses_acquired);

        $this->assertEquals($course2->id, $items[1]->id);
        $this->assertEquals(2, $items[1]->courses_acquired);

        $this->assertEquals($course3->id, $items[2]->id);
        $this->assertEquals(1, $items[2]->courses_acquired);
    }

    #[Test]
    public function it_gets_courses_by_one_training_id()
    {
        $training = Training::factory()->create();
        Course::factory()->create([
            'name' => 'Alpha Course',
            'training_id' => $training->id
        ]);
        Course::factory()->create([
            'name' => 'Beta Course'
        ]);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'training_id' => $training->id
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'training_id' => $training->id,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_multiple_training_id()
    {
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        Course::factory()->create([
            'name' => 'Alpha Course',
            'training_id' => $training1->id
        ]);
        Course::factory()->create([
            'name' => 'Beta Course'
        ]);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'training_id' => $training2->id
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'training_id' => [$training1->id, $training2->id],
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_course_dependency_id()
    {
        $dependency = Course::factory()->create();
        Course::factory()->create([
            'name' => 'Alpha Course',
            'course_dependency_id' => $dependency->id
        ]);
        Course::factory()->create([
            'name' => 'Beta Course'
        ]);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'course_dependency_id' => $dependency->id
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'course_dependency_id' => $dependency->id,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_price()
    {
        Course::factory()->create([
            'price' => 2550
        ]);
        Course::factory()->create();
        Course::factory()->create();

        $dto = CourseRepositoryDTO::fromArray([
            'price' => [2550, 2550],
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals(2550, $courses->first()->price);
    }

    #[Test]
    public function it_gets_courses_by_workload_range()
    {
        Course::factory()->create(['workload' => 10]);
        Course::factory()->create(['workload' => 20]);
        Course::factory()->create(['workload' => 40]);
        Course::factory()->create(['workload' => 80]);

        $dto = CourseRepositoryDTO::fromArray([
            'workload' => [20, 40],
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertEqualsCanonicalizing([20, 40], $courses->pluck('workload')->all());
    }

    #[Test]
    public function it_does_not_filter_by_workload_when_it_is_not_informed()
    {
        Course::factory()->count(3)->create();

        $courses = $this->repository->getCourses(CourseRepositoryDTO::fromArray([]));

        $this->assertEquals(3, $courses->total());
    }

    #[Test]
    public function it_gets_courses_by_is_active_true()
    {
        Course::factory()->create(['name' => 'Alpha Course', 'is_active' => true]);
        Course::factory()->create(['name' => 'Beta Course', 'is_active' => false]);

        $dto = CourseRepositoryDTO::fromArray([
            'is_active' => true,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
    }

    #[Test]
    public function it_gets_courses_by_is_active_false()
    {
        Course::factory()->create(['name' => 'Alpha Course', 'is_active' => true]);
        Course::factory()->create(['name' => 'Beta Course', 'is_active' => false]);

        $dto = CourseRepositoryDTO::fromArray([
            'is_active' => false,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals('Beta Course', $courses->first()->name);
    }

    #[Test]
    public function it_gets_all_courses_regardless_of_is_active_when_not_filtered()
    {
        Course::factory()->create(['name' => 'Alpha Course', 'is_active' => true]);
        Course::factory()->create(['name' => 'Beta Course', 'is_active' => false]);

        $dto = CourseRepositoryDTO::fromArray([]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
    }

    #[Test]
    public function it_gets_courses_by_entity_id()
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);
        Course::factory()->create([
            'name' => 'Alpha Course',
            'training_id' => $training->id
        ]);
        Course::factory()->create([
            'name' => 'Beta Course'
        ]);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'training_id' => $training->id
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'entity_id' => $entity->id,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_user_id()
    {
        $user = User::factory()->create();
        Course::factory()->create([
            'name' => 'Alpha Course',
            'created_by' => $user->id
        ]);
        Course::factory()->create([
            'name' => 'Beta Course',
        ]);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'created_by' => $user->id

        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'created_by' => $user->id,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_instructor_id()
    {
        $instructor = User::factory()->create();
        Course::factory()->create([
            'name' => 'Alpha Course',
            'instructor_id' => $instructor->id,
        ]);
        Course::factory()->create(['name' => 'Beta Course']);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'instructor_id' => $instructor->id,
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'instructor_id' => $instructor->id,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_tenant_id_through_the_instructor()
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $instructorA1 = User::factory()->create(['tenant_id' => $tenantA->id]);
        $instructorA2 = User::factory()->create(['tenant_id' => $tenantA->id]);
        $instructorB = User::factory()->create(['tenant_id' => $tenantB->id]);

        Course::factory()->create(['name' => 'Alpha Course', 'instructor_id' => $instructorA1->id]);
        Course::factory()->create(['name' => 'Beta Course', 'instructor_id' => $instructorB->id]);
        Course::factory()->create(['name' => 'Gamma Course', 'instructor_id' => $instructorA2->id]);

        $courses = $this->repository->getCourses(CourseRepositoryDTO::fromArray([
            'tenant_id' => $tenantA->id,
        ]));

        $this->assertEquals(2, $courses->total());
        $this->assertEquals(['Alpha Course', 'Gamma Course'], $courses->pluck('name')->all());
    }

    #[Test]
    public function it_keeps_courses_of_a_soft_deleted_instructor_in_the_tenant_filter()
    {
        $tenant = Tenant::factory()->create();
        $instructor = User::factory()->create(['tenant_id' => $tenant->id]);
        Course::factory()->create(['name' => 'Alpha Course', 'instructor_id' => $instructor->id]);
        $instructor->delete();

        $courses = $this->repository->getCourses(CourseRepositoryDTO::fromArray([
            'tenant_id' => $tenant->id,
        ]));

        $this->assertEquals(1, $courses->total());
        $this->assertEquals('Alpha Course', $courses->first()->name);
    }

    #[Test]
    public function it_combines_tenant_id_with_instructor_id_using_and()
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $instructorA = User::factory()->create(['tenant_id' => $tenantA->id]);
        $instructorB = User::factory()->create(['tenant_id' => $tenantB->id]);

        Course::factory()->create(['name' => 'Alpha Course', 'instructor_id' => $instructorA->id]);
        Course::factory()->create(['name' => 'Beta Course', 'instructor_id' => $instructorB->id]);

        $courses = $this->repository->getCourses(CourseRepositoryDTO::fromArray([
            'tenant_id' => $tenantA->id,
            'instructor_id' => $instructorB->id,
        ]));

        $this->assertEquals(0, $courses->total());
    }

    #[Test]
    public function it_gets_courses_by_multiple_instructor_id()
    {
        $instructor1 = User::factory()->create();
        $instructor2 = User::factory()->create();
        Course::factory()->create([
            'name' => 'Alpha Course',
            'instructor_id' => $instructor1->id,
        ]);
        Course::factory()->create(['name' => 'Beta Course']);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'instructor_id' => $instructor2->id,
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'instructor_id' => [$instructor1->id, $instructor2->id],
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_supervisor_id()
    {
        $supervisor = User::factory()->create();
        Course::factory()->create([
            'name' => 'Alpha Course',
            'supervisor_id' => $supervisor->id,
        ]);
        Course::factory()->create(['name' => 'Beta Course']);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'supervisor_id' => $supervisor->id,
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'supervisor_id' => $supervisor->id,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_multiple_supervisor_id()
    {
        $supervisor1 = User::factory()->create();
        $supervisor2 = User::factory()->create();
        Course::factory()->create([
            'name' => 'Alpha Course',
            'supervisor_id' => $supervisor1->id,
        ]);
        Course::factory()->create(['name' => 'Beta Course']);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'supervisor_id' => $supervisor2->id,
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'supervisor_id' => [$supervisor1->id, $supervisor2->id],
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals('Alpha Course', $courses->first()->name);
        $this->assertEquals('Gamma Course', $courses->last()->name);
    }

    #[Test]
    public function it_gets_courses_by_created_at_range()
    {
        Course::factory()->create([
            'name' => 'Alpha Course',
            'created_at' => '2026-01-01'
        ]);
        Course::factory()->create([
            'name' => 'Beta Course',
        ]);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'created_at' => '2026-01-05'
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'created_at' => ['2026-01-03', '2026-01-06']
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals('Gamma Course', $courses->first()->name);
    }

    #[Test]
    public function it_gets_courses_by_user_id_updated_at_range()
    {
        Course::factory()->create([
            'name' => 'Alpha Course',
            'updated_at' => '2026-01-01'
        ]);
        Course::factory()->create([
            'name' => 'Beta Course',
        ]);
        Course::factory()->create([
            'name' => 'Gamma Course',
            'updated_at' => '2026-01-05'
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-03', '2026-01-06']
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals('Gamma Course', $courses->first()->name);
    }

    #[Test]
    public function it_gets_all_courses_when_no_filter_with_paginate_set()
    {
        Course::factory()->count(10)->create();

        $dto = CourseRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(10, $courses->total());
        $this->assertCount(5, $courses->items());
    }

    #[Test]
    public function it_gets_all_courses_when_no_filter_with_no_paginate_set()
    {
        Course::factory()->count(15)->create();

        $dto = CourseRepositoryDTO::fromArray([
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(15, $courses->total());
        $this->assertCount(10, $courses->items());
    }

    #[Test]
    public function it_gets_all_courses_when_perpage_is_all()
    {
        Course::factory()->count(12)->create();

        $dto = CourseRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_courses_when_no_filter_with_order_column_and_order_direction_set()
    {
        $course1 = Course::factory()->create(['name' => 'CourseC']);
        $course2 = Course::factory()->create(['name' => 'CourseA']);
        $course3 = Course::factory()->create(['name' => 'CourseB']);

        $dto = CourseRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC
        ]);

        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(3, $courses->total());
        $this->assertCount(3, $courses->items());
        $this->assertEquals($course1->name, $courses[0]->name);
        $this->assertEquals($course3->name, $courses[1]->name);
        $this->assertEquals($course2->name, $courses[2]->name);
    }

    #[Test]
    public function it_gets_course_by_id()
    {
        $course = Course::factory()->create(['name' => 'Specific Course']);

        $foundCourse = $this->repository->getCourseById($course->id);

        $this->assertNotNull($foundCourse);
        $this->assertEquals('Specific Course', $foundCourse->name);
        $this->assertEquals($course->id, $foundCourse->id);
    }

    #[Test]
    public function it_updates_course()
    {
        $training = Training::factory()->create();
        $dependency = Course::factory()->create();

        $course = Course::factory()->create([
            'name' => 'Test Course',
            'training_id' => $training->id,
            'course_dependency_id' => $dependency->id,
            'price' => 111.11
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'name' => 'Test Course',
            'training_id' => $training->id,
            'course_dependency_id' => $dependency->id,
            'price' => 111.11
        ]);

        $updatedCourse = $this->repository->update($dto, $course);

        $this->assertEquals($dto->name, $updatedCourse->name);
        $this->assertEquals($dto->training_id, $updatedCourse->training_id);
        $this->assertEquals($dto->course_dependency_id, $updatedCourse->course_dependency_id);
        $this->assertEquals($dto->price, $updatedCourse->price);
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => $dto->name
        ]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldDependency = Course::factory()->create();
        $newDependency = Course::factory()->create();

        $course = Course::factory()->create([
            'name' => 'Original Name',
            'course_dependency_id' => $oldDependency->id
        ]);

        $dto = CourseRepositoryDTO::fromArray([
            'name' => 'Updated Name',
            'course_dependency_id' => $newDependency->id,
        ]);

        $updatedCourse = $this->repository->update($dto, $course);

        $this->assertEquals($dto->name, $updatedCourse->name);
        $this->assertEquals($dto->course_dependency_id, $updatedCourse->course_dependency_id);
    }

    #[Test]
    public function it_deletes_course()
    {
        $course = Course::factory()->create();
        $courseId = $course->id;

        $this->repository->delete($course);

        $this->assertSoftDeleted('courses', ['id' => $courseId]);
    }

    #[Test]
    public function it_finds_a_deleted_course_by_id_with_trashed()
    {
        $course = Course::factory()->create();
        $course->delete();

        $found = $this->repository->getCourseByIdWithTrashed($course->id);

        $this->assertEquals($course->id, $found->id);
        $this->assertTrue($found->trashed());
    }

    #[Test]
    public function it_does_not_find_a_deleted_course_by_the_regular_get_by_id()
    {
        $course = Course::factory()->create();
        $course->delete();

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->getCourseById($course->id);
    }

    #[Test]
    public function it_restores_a_deleted_course_keeping_its_data_and_loading_relations()
    {
        $course = Course::factory()->create(['video_path' => 'courses/1/video.mp4']);
        $node = Node::factory()->create(['course_id' => $course->id]);
        Lesson::factory()->create(['node_id' => $node->id]);
        $course->delete();

        $restored = $this->repository->restore($this->repository->getCourseByIdWithTrashed($course->id));

        $this->assertNotSoftDeleted('courses', ['id' => $course->id]);
        $this->assertFalse($restored->trashed());
        $this->assertSame('courses/1/video.mp4', $restored->video_path);
        $this->assertTrue($restored->relationLoaded('training'));
        $this->assertEquals(1, $restored->lessons_count);
    }

    private function acquire(User $buyer, Course $course, array $pivot = []): void
    {
        $buyer->courses()->attach($course->id, array_merge(['created_at' => now()->startOfMonth()], $pivot));
    }

    private function mostAcquired(array $filters = []): array
    {
        $dto = CourseRepositoryDTO::fromArray(array_merge([
            'perPage' => 50,
            'time_range' => TimeRange::MONTHLY,
        ], $filters));

        return collect($this->repository->getMostAcquiredCourses($dto)->items())
            ->pluck('courses_acquired', 'id')
            ->all();
    }

    #[Test]
    public function most_acquired_filters_by_instructor_id()
    {
        $instructor = User::factory()->create();
        $mine = Course::factory()->create(['instructor_id' => $instructor->id]);
        $other = Course::factory()->create();
        $buyer = User::factory()->create();
        $this->acquire($buyer, $mine);
        $this->acquire($buyer, $other);

        $result = $this->mostAcquired(['instructor_id' => $instructor->id]);

        $this->assertSame([$mine->id => 1], $result);
    }

    #[Test]
    public function most_acquired_filters_by_array_of_instructor_ids()
    {
        $i1 = User::factory()->create();
        $i2 = User::factory()->create();
        $c1 = Course::factory()->create(['instructor_id' => $i1->id]);
        $c2 = Course::factory()->create(['instructor_id' => $i2->id]);
        $c3 = Course::factory()->create();
        $buyer = User::factory()->create();
        foreach ([$c1, $c2, $c3] as $c) {
            $this->acquire($buyer, $c);
        }

        $result = $this->mostAcquired(['instructor_id' => [$i1->id, $i2->id]]);

        $this->assertEqualsCanonicalizing([$c1->id, $c2->id], array_keys($result));
    }

    #[Test]
    public function most_acquired_filters_by_created_by_and_supervisor_id()
    {
        $creator = User::factory()->create();
        $supervisor = User::factory()->create();
        $byCreator = Course::factory()->create(['created_by' => $creator->id]);
        $bySupervisor = Course::factory()->create(['supervisor_id' => $supervisor->id]);
        $buyer = User::factory()->create();
        $this->acquire($buyer, $byCreator);
        $this->acquire($buyer, $bySupervisor);

        $this->assertSame([$byCreator->id => 1], $this->mostAcquired(['created_by' => $creator->id]));
        $this->assertSame([$bySupervisor->id => 1], $this->mostAcquired(['supervisor_id' => $supervisor->id]));
    }

    #[Test]
    public function most_acquired_filters_by_entity_id()
    {
        $training = Training::factory()->create();
        $inEntity = Course::factory()->create(['training_id' => $training->id]);
        $outside = Course::factory()->create();
        $buyer = User::factory()->create();
        $this->acquire($buyer, $inEntity);
        $this->acquire($buyer, $outside);

        $result = $this->mostAcquired(['entity_id' => $training->entity_id]);

        $this->assertSame([$inEntity->id => 1], $result);
    }

    #[Test]
    public function most_acquired_scopes_buyers_by_tenant_id()
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $course = Course::factory()->create();
        $this->acquire(User::factory()->create(['tenant_id' => $tenantA->id]), $course);
        $this->acquire(User::factory()->create(['tenant_id' => $tenantA->id]), $course);
        $this->acquire(User::factory()->create(['tenant_id' => $tenantB->id]), $course);

        $result = $this->mostAcquired(['tenant_id' => $tenantA->id]);

        // conta so as aquisicoes feitas por compradores do tenant A
        $this->assertSame([$course->id => 2], $result);
    }

    #[Test]
    public function most_acquired_scopes_buyers_by_customer_id()
    {
        $customerA = Customer::factory()->create();
        $customerB = Customer::factory()->create();
        $course = Course::factory()->create();
        $this->acquire(User::factory()->create(['customer_id' => $customerA->id]), $course);
        $this->acquire(User::factory()->create(['customer_id' => $customerB->id]), $course);
        $this->acquire(User::factory()->create(['customer_id' => $customerB->id]), $course);

        $result = $this->mostAcquired(['customer_id' => $customerB->id]);

        $this->assertSame([$course->id => 2], $result);
    }

    #[Test]
    public function most_acquired_combines_instructor_and_tenant_with_and()
    {
        $tenant = Tenant::factory()->create();
        $instructor = User::factory()->create();
        $mine = Course::factory()->create(['instructor_id' => $instructor->id]);
        $notMine = Course::factory()->create();
        $insider = User::factory()->create(['tenant_id' => $tenant->id]);
        $outsider = User::factory()->create();

        $this->acquire($insider, $mine);
        $this->acquire($outsider, $mine);
        $this->acquire($insider, $notMine);

        $result = $this->mostAcquired([
            'instructor_id' => $instructor->id,
            'tenant_id' => $tenant->id,
        ]);

        $this->assertSame([$mine->id => 1], $result);
    }

    #[Test]
    public function most_acquired_filters_by_acquisition_created_at_range()
    {
        $course = Course::factory()->create();
        $buyerIn = User::factory()->create();
        $buyerOut = User::factory()->create();
        $this->acquire($buyerIn, $course, ['created_at' => now()->startOfMonth()->addDay()]);
        $this->acquire($buyerOut, $course, ['created_at' => now()->startOfMonth()]);

        $result = $this->mostAcquired([
            'created_at' => [
                now()->startOfMonth()->addDay()->startOfDay()->format('Y-m-d H:i:s'),
                now()->startOfMonth()->addDay()->endOfDay()->format('Y-m-d H:i:s'),
            ],
        ]);

        $this->assertSame([$course->id => 1], $result);
    }

    #[Test]
    public function most_acquired_filters_by_array_of_created_by()
    {
        $c1 = User::factory()->create();
        $c2 = User::factory()->create();
        $course1 = Course::factory()->create(['created_by' => $c1->id]);
        $course2 = Course::factory()->create(['created_by' => $c2->id]);
        $course3 = Course::factory()->create();
        $buyer = User::factory()->create();
        foreach ([$course1, $course2, $course3] as $course) {
            $this->acquire($buyer, $course);
        }

        $result = $this->mostAcquired(['created_by' => [$c1->id, $c2->id]]);

        $this->assertEqualsCanonicalizing([$course1->id, $course2->id], array_keys($result));
    }

    #[Test]
    public function most_acquired_filters_by_array_of_supervisor_ids()
    {
        $s1 = User::factory()->create();
        $s2 = User::factory()->create();
        $course1 = Course::factory()->create(['supervisor_id' => $s1->id]);
        $course2 = Course::factory()->create(['supervisor_id' => $s2->id]);
        $course3 = Course::factory()->create();
        $buyer = User::factory()->create();
        foreach ([$course1, $course2, $course3] as $course) {
            $this->acquire($buyer, $course);
        }

        $result = $this->mostAcquired(['supervisor_id' => [$s1->id, $s2->id]]);

        $this->assertEqualsCanonicalizing([$course1->id, $course2->id], array_keys($result));
    }

    #[Test]
    public function most_acquired_filters_by_array_of_entity_ids()
    {
        $t1 = Training::factory()->create();
        $t2 = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $t1->id]);
        $course2 = Course::factory()->create(['training_id' => $t2->id]);
        $course3 = Course::factory()->create();
        $buyer = User::factory()->create();
        foreach ([$course1, $course2, $course3] as $course) {
            $this->acquire($buyer, $course);
        }

        $result = $this->mostAcquired(['entity_id' => [$t1->entity_id, $t2->entity_id]]);

        $this->assertEqualsCanonicalizing([$course1->id, $course2->id], array_keys($result));
    }

    #[Test]
    public function most_acquired_filters_by_acquisition_updated_at_range()
    {
        $course = Course::factory()->create();
        $buyerIn = User::factory()->create();
        $buyerOut = User::factory()->create();
        $this->acquire($buyerIn, $course, ['updated_at' => now()->startOfMonth()->addDays(2)]);
        $this->acquire($buyerOut, $course, ['updated_at' => now()->startOfMonth()->addDays(10)]);

        $result = $this->mostAcquired([
            'updated_at' => [
                now()->startOfMonth()->addDays(2)->startOfDay()->format('Y-m-d H:i:s'),
                now()->startOfMonth()->addDays(2)->endOfDay()->format('Y-m-d H:i:s'),
            ],
        ]);

        $this->assertSame([$course->id => 1], $result);
    }

    private function courseWithExam(bool $examActive): Course
    {
        $course = Course::factory()->create();
        Exam::factory()->create([
            'course_id' => $course->id,
            'node_id' => null,
            'is_active' => $examActive,
        ]);

        return $course;
    }

    #[Test]
    public function it_loads_exam_active_relation_only_with_the_active_exam_on_list()
    {
        $withActive = $this->courseWithExam(true);
        $withInactive = $this->courseWithExam(false);

        $dto = CourseRepositoryDTO::fromArray(['perPage' => 'all']);
        $courses = $this->repository->getCourses($dto)->keyBy('id');

        $this->assertTrue($courses[$withActive->id]->relationLoaded('examActive'));
        $this->assertNotNull($courses[$withActive->id]->examActive);
        $this->assertTrue($courses[$withInactive->id]->relationLoaded('examActive'));
        $this->assertNull($courses[$withInactive->id]->examActive);
    }

    #[Test]
    public function it_ignores_exam_active_param_and_keeps_exam_active_relation_filtered_on_list()
    {
        $withActive = $this->courseWithExam(true);
        $withInactive = $this->courseWithExam(false);

        $dto = CourseRepositoryDTO::fromArray(['exam_active' => false, 'perPage' => 'all']);
        $courses = $this->repository->getCourses($dto)->keyBy('id');

        $this->assertNotNull($courses[$withActive->id]->examActive);
        $this->assertNull($courses[$withInactive->id]->examActive);
    }

    #[Test]
    public function it_loads_exam_regardless_of_is_active_when_exam_active_is_not_informed_on_list()
    {
        $withActive = $this->courseWithExam(true);
        $withInactive = $this->courseWithExam(false);

        $dto = CourseRepositoryDTO::fromArray(['perPage' => 'all']);
        $courses = $this->repository->getCourses($dto)->keyBy('id');

        $this->assertNotNull($courses[$withActive->id]->exam);
        $this->assertNotNull($courses[$withInactive->id]->exam);
    }

    #[Test]
    public function it_keeps_the_course_in_the_list_when_its_exam_is_filtered_out()
    {
        $this->courseWithExam(false);

        $dto = CourseRepositoryDTO::fromArray(['exam_active' => true]);
        $courses = $this->repository->getCourses($dto);

        $this->assertEquals(1, $courses->total());
    }

    #[Test]
    public function it_does_not_treat_a_node_exam_as_the_course_final_exam()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        Exam::factory()->create([
            'course_id' => $course->id,
            'node_id' => $node->id,
            'is_active' => true,
        ]);

        $dto = CourseRepositoryDTO::fromArray(['perPage' => 'all']);
        $found = $this->repository->getCourses($dto)->firstWhere('id', $course->id);

        $this->assertNull($found->exam);
    }

    #[Test]
    public function it_shows_course_with_exam_active_relation_only_with_the_active_exam()
    {
        $withActive = $this->courseWithExam(true);
        $withInactive = $this->courseWithExam(false);

        $dto = CourseRepositoryDTO::fromArray([]);

        $this->assertNotNull($this->repository->showCourseById($dto, $withActive->id)->examActive);
        $this->assertNull($this->repository->showCourseById($dto, $withInactive->id)->examActive);
    }

    #[Test]
    public function it_shows_course_with_exam_regardless_of_is_active_when_exam_active_is_not_informed()
    {
        $withInactive = $this->courseWithExam(false);

        $dto = CourseRepositoryDTO::fromArray([]);

        $this->assertNotNull($this->repository->showCourseById($dto, $withInactive->id)->exam);
    }

    #[Test]
    public function it_shows_course_with_relations_and_lessons_count_loaded()
    {
        $course = $this->courseWithExam(true);

        $found = $this->repository->showCourseById(CourseRepositoryDTO::fromArray([]), $course->id);

        foreach (['training', 'dependency', 'created_by_user', 'supervisor', 'instructor', 'nodes', 'exam'] as $relation) {
            $this->assertTrue($found->relationLoaded($relation), "Relation $relation should be loaded");
        }
        $this->assertNotNull($found->lessons_count);
    }

    #[Test]
    public function it_throws_when_showing_non_existent_course()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->repository->showCourseById(CourseRepositoryDTO::fromArray([]), 999999);
    }

    #[Test]
    public function it_gets_course_by_id_with_relations_exam_and_lessons_count_loaded()
    {
        $course = $this->courseWithExam(false);

        $found = $this->repository->getCourseById($course->id);

        foreach (['training', 'dependency', 'created_by_user', 'supervisor', 'instructor', 'nodes', 'exam'] as $relation) {
            $this->assertTrue($found->relationLoaded($relation), "Relation $relation should be loaded");
        }
        $this->assertNotNull($found->lessons_count);
    }

    #[Test]
    public function most_acquired_returns_the_course_thumbnail_path(){
        $subject = '/blobServices/default/containers/c/blobs/courses/1/thumbnail.png';
        $withThumb = Course::factory()->create(['thumbnail_path' => $subject]);
        $withoutThumb = Course::factory()->create(['thumbnail_path' => null]);

        $user = User::factory()->create();
        $this->acquire($user, $withThumb);
        $this->acquire($user, $withoutThumb);

        $dto = CourseRepositoryDTO::fromArray(['perPage' => 50, 'time_range' => TimeRange::MONTHLY]);
        $items = collect($this->repository->getMostAcquiredCourses($dto)->items())->keyBy('id');

        $this->assertSame($subject, $items[$withThumb->id]->thumbnail_path);
        $this->assertNull($items[$withoutThumb->id]->thumbnail_path);
    }

    #[Test]
    public function it_keeps_the_thumbnail_path_when_it_is_not_sent_on_update()
    {
        $stored = '/blobServices/default/containers/c/blobs/courses/1/t.png';
        $course = Course::factory()->create(['thumbnail_path' => $stored]);

        $this->repository->update(CourseRepositoryDTO::fromArray(['name' => 'Renamed course']), $course);

        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Renamed course', 'thumbnail_path' => $stored]);
    }
}
