<?php

namespace Repository;

use App\Models\Exam;
use App\DTO\Repository\Course\CoursesByUserPreferencesRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\TrainingTypes;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Implementation\Course\CoursesByUserPreferenceRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CoursesByUserPreferenceRepositoryTest extends TestCase
{
    private CoursesByUserPreferenceRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(CoursesByUserPreferenceRepository::class);
    }

    #[Test]
    public function it_returns_courses_not_owned_filtered_by_training_type()
    {
        $user = User::factory()->create();

        $training1 = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        $training2 = Training::factory()->create(['training_type' => TrainingTypes::TECHNICAL->value]);
        $training3 = Training::factory()->create(['training_type' => TrainingTypes::FINANCIAL->value]);

        $course1 = Course::factory()->create(['name' => 'Commercial Course', 'training_id' => $training1->id]);
        $course2 = Course::factory()->create(['name' => 'Technical Course',    'training_id' => $training2->id]);
        Course::factory()->create(['name' => 'Financial Course', 'training_id' => $training3->id]);

        $preference = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'perPage'     => 10,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Commercial Course', $result->first()->name);
    }

    #[Test]
    public function it_eager_loads_training_and_entity()
    {
        $user = User::factory()->create();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);
        Course::factory()->create(['training_id' => $training->id]);

        $preference = ['training_type' => null, 'entity_id' => $entity->id];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'perPage'     => 10,
        ]);

        $course = $this->repository->getCourses($dto)->first();

        $this->assertTrue($course->relationLoaded('training'));
        $this->assertTrue($course->training->relationLoaded('entity'));
        $this->assertEquals($entity->id, $course->training->entity->id);
    }

    #[Test]
    public function it_returns_courses_not_owned_filtered_by_entity_id()
    {
        $user   = User::factory()->create();
        $entity = Entity::factory()->create();

        $training1 = Training::factory()->create(['entity_id' => $entity->id]);
        $training2 = Training::factory()->create();

        Course::factory()->create(['name' => 'Entity Course',  'training_id' => $training1->id]);
        Course::factory()->create(['name' => 'Other Course',   'training_id' => $training2->id]);

        $preference = ['entity_id' => $entity->id, 'training_type' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'perPage'     => 10,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Entity Course', $result->first()->name);
    }

    #[Test]
    public function it_returns_courses_matching_any_preference_with_or_logic()
    {
        $user   = User::factory()->create();
        $entity = Entity::factory()->create();

        $training1 = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        $training2 = Training::factory()->create(['entity_id' => $entity->id, 'training_type' => TrainingTypes::TECHNICAL->value]);
        $training3 = Training::factory()->create(['training_type' => TrainingTypes::FINANCIAL->value]);

        Course::factory()->create(['name' => 'Commercial Course', 'training_id' => $training1->id]);
        Course::factory()->create(['name' => 'Entity Course',     'training_id' => $training2->id]);
        Course::factory()->create(['name' => 'Unrelated Course',  'training_id' => $training3->id]);

        $pref1 = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];
        $pref2 = ['entity_id' => $entity->id, 'training_type' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$pref1, $pref2]),
            'perPage'     => 10,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals(2, $result->total());
        $names = $result->pluck('name')->toArray();
        $this->assertContains('Commercial Course', $names);
        $this->assertContains('Entity Course', $names);
        $this->assertNotContains('Unrelated Course', $names);
    }

    #[Test]
    public function it_excludes_courses_already_owned_by_user()
    {
        $user    = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);

        $ownedCourse  = Course::factory()->create(['name' => 'Owned Course',    'training_id' => $training->id]);
        $freeCourse   = Course::factory()->create(['name' => 'Available Course', 'training_id' => $training->id]);

        $user->courses()->attach($ownedCourse->id);

        $preference = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'perPage'     => 10,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Available Course', $result->first()->name);
    }

    #[Test]
    public function it_returns_empty_when_all_matching_courses_are_owned()
    {
        $user    = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        $course  = Course::factory()->create(['training_id' => $training->id]);

        $user->courses()->attach($course->id);

        $preference = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'perPage'     => 10,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals(0, $result->total());
        $this->assertEmpty($result->items());
    }

    #[Test]
    public function it_filters_by_created_at_range()
    {
        $user    = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);

        Course::factory()->create(['name' => 'Old Course',    'training_id' => $training->id, 'created_at' => '2026-01-01']);
        Course::factory()->create(['name' => 'Target Course', 'training_id' => $training->id, 'created_at' => '2026-01-15']);

        $preference = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'created_at'  => ['2026-01-10', '2026-01-20'],
            'perPage'     => 10,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Target Course', $result->first()->name);
    }

    #[Test]
    public function it_filters_by_updated_at_range()
    {
        $user    = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);

        Course::factory()->create(['name' => 'Old Course',    'training_id' => $training->id, 'updated_at' => '2026-01-01']);
        Course::factory()->create(['name' => 'Target Course', 'training_id' => $training->id, 'updated_at' => '2026-01-15']);

        $preference = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'updated_at'  => ['2026-01-10', '2026-01-20'],
            'perPage'     => 10,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Target Course', $result->first()->name);
    }

    #[Test]
    public function it_respects_pagination()
    {
        $user    = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        Course::factory()->count(10)->create(['training_id' => $training->id]);

        $preference = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'perPage'     => 4,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals(10, $result->total());
        $this->assertCount(4, $result->items());
    }

    #[Test]
    public function it_gets_all_courses_when_perpage_is_all()
    {
        $user    = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        Course::factory()->count(12)->create(['training_id' => $training->id]);

        $preference = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'     => $user->id,
            'preferences' => collect([$preference]),
            'perPage'     => 'all',
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_orders_results_by_column_and_direction()
    {
        $user    = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);

        Course::factory()->create(['name' => 'Course C', 'training_id' => $training->id]);
        Course::factory()->create(['name' => 'Course A', 'training_id' => $training->id]);
        Course::factory()->create(['name' => 'Course B', 'training_id' => $training->id]);

        $preference = ['training_type' => TrainingTypes::COMMERCIAL->value, 'entity_id' => null];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id'        => $user->id,
            'preferences'    => collect([$preference]),
            'perPage'        => 10,
            'orderColumn'    => 'name',
            'orderDirection' => OrderDirection::ASC,
        ]);

        $result = $this->repository->getCourses($dto);

        $this->assertEquals('Course A', $result->items()[0]->name);
        $this->assertEquals('Course B', $result->items()[1]->name);
        $this->assertEquals('Course C', $result->items()[2]->name);
    }

    private function preferenceDto(User $user, Training $training, array $extra = []): CoursesByUserPreferencesRepositoryDTO
    {
        return CoursesByUserPreferencesRepositoryDTO::fromArray(array_merge([
            'user_id'     => $user->id,
            'preferences' => collect([['training_type' => $training->training_type, 'entity_id' => null]]),
            'perPage'     => 'all',
        ], $extra));
    }

    #[Test]
    public function it_loads_only_the_active_exam_of_each_course()
    {
        $user = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        $withActive = Course::factory()->create(['training_id' => $training->id, 'is_active' => true]);
        $withInactive = Course::factory()->create(['training_id' => $training->id, 'is_active' => true]);
        Exam::factory()->create(['course_id' => $withActive->id, 'node_id' => null, 'is_active' => true]);
        Exam::factory()->create(['course_id' => $withInactive->id, 'node_id' => null, 'is_active' => false]);

        $courses = $this->repository->getCourses($this->preferenceDto($user, $training))->keyBy('id');

        $this->assertNotNull($courses[$withActive->id]->exam);
        $this->assertNull($courses[$withInactive->id]->exam);
    }

    #[Test]
    public function it_returns_only_active_courses()
    {
        $user = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        $active = Course::factory()->create(['training_id' => $training->id, 'is_active' => true]);
        Course::factory()->create(['training_id' => $training->id, 'is_active' => false]);

        $courses = $this->repository->getCourses($this->preferenceDto($user, $training));

        $this->assertCount(1, $courses);
        $this->assertEquals($active->id, $courses->first()->id);
    }

    #[Test]
    public function it_filters_by_created_at_without_ambiguous_column_errors()
    {
        $user = User::factory()->create();
        $training = Training::factory()->create(['training_type' => TrainingTypes::COMMERCIAL->value]);
        $course = Course::factory()->create(['training_id' => $training->id, 'is_active' => true]);
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => true]);

        $dto = $this->preferenceDto($user, $training, [
            'created_at' => [now()->subDay()->toDateTimeString(), now()->addDay()->toDateTimeString()],
        ]);

        $this->assertCount(1, $this->repository->getCourses($dto));
    }
}
