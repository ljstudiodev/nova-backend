<?php

namespace Service;

use App\DTO\Response\MostAcquiredCoursesResponseDTO;
use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\DTO\Service\Course\CourseServiceDTO;
use App\Enums\TimeRange;
use App\Events\CourseCreatedEvent;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Tenant;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use App\Services\Implementation\Course\CourseService;
use App\Validators\Course\CourseValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use App\Jobs\AzureBlobDeleteJob;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_course_list_and_default_paginate_qtd()
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);
        $dependency = Course::factory()->create();
        $course = Course::factory()->count(15)->create([
            'training_id' => $training->id,
            'course_dependency_id' => $dependency->id,
        ]);
        $paginated = new LengthAwarePaginator($course->take(10), 10,10,1);

        $dto = CourseServiceDTO::fromArray([
            'training_id' => $training->id,
            'course_dependency_id' => $dependency->id
        ]);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($course[$key]->id, $data->id);
            $this->assertEquals($course[$key]->name, $data->name);
            $this->assertEquals($course[$key]->price, $data->price);
            $this->assertInstanceOf(Course::class, $course[$key]->dependency);
            $this->assertInstanceOf(Training::class, $course[$key]->training);
            $this->assertEquals($course[$key]->training->id, $data->training->id);
            $this->assertEquals($course[$key]->training->name, $data->training->name);
            $this->assertEquals($course[$key]->training->training_type, $data->training->training_type);
            $this->assertInstanceOf(Entity::class, $course[$key]->training->entity);
            $this->assertEquals($course[$key]->training->entity->id, $data->training->entity->id);
            $this->assertEquals($course[$key]->training->entity->name, $data->training->entity->name);
            $this->assertEquals($course[$key]->training->entity->logo, $data->training->entity->logo);
            $this->assertEquals($course[$key]->training->entity->created_at, $data->training->entity->created_at);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $course = Course::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($course->take(8), 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_courses_list_by_one_training_id()
    {
        $training = Training::factory()->create();
        $courseFiltered = Course::factory()->create(['training_id' => $training->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'training_id' => $training->id
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($courseFiltered->training->id, $result->items()[0]->training->id);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_training_id()
    {
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'training_id' => [$training1->id, $training2->id]
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($course1->training_id, $result->items()[0]['training']['id']);
        $this->assertEquals($course2->training_id, $result->items()[1]['training']['id']);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_training_id()
    {
        $training = Training::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('getCourses');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'training_id' => [$training->name]
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The training id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_courses_list_by_one_dependency_id()
    {
        $dependency = Course::factory()->create();
        $courseFiltered = Course::factory()->create(['course_dependency_id' => $dependency->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'course_dependency_id' => $dependency->id
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($courseFiltered->dependency->id, $result->items()[0]->dependency->id);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_dependencies_id()
    {
        $dependency1 = Course::factory()->create();
        $dependency2 = Course::factory()->create();
        $course1 = Course::factory()->create(['course_dependency_id' => $dependency1->id]);
        $course2 = Course::factory()->create(['course_dependency_id' => $dependency2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'course_dependency_id' => [$dependency1->id, $dependency2->id]
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($course1->course_dependency_id, $result->items()[0]['dependency']['id']);
        $this->assertEquals($course2->course_dependency_id, $result->items()[1]['dependency']['id']);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_dependency_id()
    {
        $dependency = Course::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('getCourses');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'course_dependency_id' => [$dependency->name]
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The course dependency id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_courses_list_by_one_entity_id()
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);
        $courseFiltered = Course::factory()->create(['training_id' => $training->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'entity_id' => $entity->id
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($courseFiltered->training->entity->id, $result->items()[0]->training->entity->id);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_entities_id()
    {
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();
        $training1 = Training::factory()->create(['entity_id' => $entity1->id]);
        $training2 = Training::factory()->create(['entity_id' => $entity2->id]);
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'entity_id' => [$entity1->id, $entity2->id]
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($course1->training->entity->id, $result->items()[0]['training']['entity']['id']);
        $this->assertEquals($course2->training->entity->id, $result->items()[1]['training']['entity']['id']);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_entity_id()
    {
        $entity = Course::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('getCourses');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'entity_id' => [$entity->name]
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The entity id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_courses_list_by_one_created_by()
    {
        $mockUser = User::factory()->create();
        $courseFiltered = Course::factory()->create(['created_by' => $mockUser->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'created_by' => $mockUser->id
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($courseFiltered->created_by_user->id, $result->items()[0]->created_by_user->id);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_created_by()
    {
        $mockUser1 = User::factory()->create();
        $mockUser2 = User::factory()->create();
        $course1 = Course::factory()->create(['created_by' => $mockUser1->id]);
        $course2 = Course::factory()->create(['created_by' => $mockUser2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'created_by' => [$mockUser1->id, $mockUser2->id]
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($course1->created_by_user->id, $result->items()[0]['created_by_user']['id']);
        $this->assertEquals($course2->created_by_user->id, $result->items()[1]['created_by_user']['id']);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_created_by()
    {
        $mockUser = User::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('getCourses');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'created_by' => [$mockUser->name]
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The created by must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_courses_list_by_one_instructor_id()
    {
        $instructor = User::factory()->create();
        $courseFiltered = Course::factory()->create(['instructor_id' => $instructor->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 1, 8, 1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'instructor_id' => $instructor->id,
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($courseFiltered->instructor->id, $result->items()[0]->instructor->id);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_instructor_id()
    {
        $instructor1 = User::factory()->create();
        $instructor2 = User::factory()->create();
        $course1 = Course::factory()->create(['instructor_id' => $instructor1->id]);
        $course2 = Course::factory()->create(['instructor_id' => $instructor2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 2, 8, 1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'instructor_id' => [$instructor1->id, $instructor2->id],
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($course1->instructor->id, $result->items()[0]->instructor->id);
        $this->assertEquals($course2->instructor->id, $result->items()[1]->instructor->id);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_instructor_id()
    {
        $instructor = User::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('getCourses');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'instructor_id' => [$instructor->name],
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The instructor id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_passes_tenant_id_to_the_repository_dto_on_list()
    {
        $tenant = Tenant::factory()->create();
        $paginated = new LengthAwarePaginator([], 0, 8, 1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->withArgs(fn ($dto) => $dto instanceof CourseRepositoryDTO && $dto->tenant_id === $tenant->id)
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'tenant_id' => $tenant->id,
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertSame($paginated, $result);
    }

    #[Test]
    public function it_passes_a_null_tenant_id_to_the_repository_dto_when_not_informed_on_list()
    {
        $paginated = new LengthAwarePaginator([], 0, 8, 1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->withArgs(fn ($dto) => $dto->tenant_id === null)
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $service->list(CourseServiceDTO::fromArray([]));

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_returns_empty_list_when_filtering_courses_by_nonexistent_tenant_id()
    {
        // tenant_id aceita inteiro ou array de inteiros e nao tem mais regra exists: id inexistente so nao casa com nada.
        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list(CourseServiceDTO::fromArray(['tenant_id' => 999999]));

        $this->assertCount(0, $result->items());
    }

    #[Test]
    public function it_accepts_an_array_of_tenant_ids_on_courses_list()
    {
        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list(CourseServiceDTO::fromArray(['tenant_id' => [1, 2]]));

        $this->assertCount(0, $result->items());
    }

    #[Test]
    public function it_fails_filters_courses_list_by_non_integer_tenant_id()
    {
        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('getCourses');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The tenant id must be an integer or an array of integers.');
        $service->list(CourseServiceDTO::fromArray(['tenant_id' => [1, 'abc']]));
    }

    #[Test]
    public function it_filters_courses_list_by_one_supervisor_id()
    {
        $supervisor = User::factory()->create();
        $courseFiltered = Course::factory()->create(['supervisor_id' => $supervisor->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 1, 8, 1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'supervisor_id' => $supervisor->id,
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($courseFiltered->supervisor->id, $result->items()[0]->supervisor->id);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_supervisor_id()
    {
        $supervisor1 = User::factory()->create();
        $supervisor2 = User::factory()->create();
        $course1 = Course::factory()->create(['supervisor_id' => $supervisor1->id]);
        $course2 = Course::factory()->create(['supervisor_id' => $supervisor2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 2, 8, 1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'supervisor_id' => [$supervisor1->id, $supervisor2->id],
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($course1->supervisor->id, $result->items()[0]->supervisor->id);
        $this->assertEquals($course2->supervisor->id, $result->items()[1]->supervisor->id);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_supervisor_id()
    {
        $supervisor = User::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('getCourses');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'supervisor_id' => [$supervisor->name],
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The supervisor id must be an integer or an array of integers.');
        $service->list($dto);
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

        $dto = CourseServiceDTO::fromArray([
            'perPage' => 5,
            'time_range' => TimeRange::MONTHLY->value,
        ]);

        $dtoResponseCollection = collect([
            MostAcquiredCoursesResponseDTO::fromQuery((object)[
                'id' => $course1->id,
                'name' => $course1->name,
                'courses_acquired' => 3
            ]),
            MostAcquiredCoursesResponseDTO::fromQuery((object)[
                'id' => $course2->id,
                'name' => $course2->name,
                'courses_acquired' => 2
            ]),
            MostAcquiredCoursesResponseDTO::fromQuery((object)[
                'id' => $course3->id,
                'name' => $course3->name,
                'courses_acquired' => 1
            ]),
        ]);

        $paginated = new LengthAwarePaginator($dtoResponseCollection, 10,8,1);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getMostAcquiredCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());

        $response = $service->getMostAcquiredCourses($dto);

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
    public function it_returns_correct_data_types_for_course_find_by_id()
    {
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);
        $dependency = Course::factory()->create();
        $course = Course::factory()->create([
            'training_id' => $training->id,
            'course_dependency_id' => $dependency->id,
        ]);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('showCourseById')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $data = $service->show(CourseServiceDTO::fromArray([]), $course->id);

        $this->assertEquals($course->id, $data->id);
        $this->assertEquals($course->name, $data->name);
        $this->assertEquals($course->price, $data->price);
        $this->assertInstanceOf(Course::class, $course->dependency);
        $this->assertInstanceOf(Training::class, $course->training);
        $this->assertEquals($course->training->id, $data->training->id);
        $this->assertEquals($course->training->name, $data->training->name);
        $this->assertEquals($course->training->training_type, $data->training->training_type);
        $this->assertInstanceOf(Entity::class, $course->training->entity);
        $this->assertEquals($course->training->entity->id, $data->training->entity->id);
        $this->assertEquals($course->training->entity->name, $data->training->entity->name);
        $this->assertEquals($course->training->entity->logo, $data->training->entity->logo);
        $this->assertEquals($course->training->entity->created_at, $data->training->entity->created_at);
    }

    #[Test]
    public function it_returns_for_non_existent_course_find_by_id()
    {
        $randomId = random_int(2,10);
        Course::factory()->create(['id' => 1]);
        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('showCourseById')
            ->once()
            ->with(Mockery::type(CourseRepositoryDTO::class), $randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $this->expectException(ModelNotFoundException::class);

        $service = new CourseService($courseRepository, new CourseValidator());
        $service->show(CourseServiceDTO::fromArray([]), $randomId);
    }

    #[Test]
    public function it_creates_course_and_returns_correct_structure()
    {
        Event::fake([CourseCreatedEvent::class]);

        $created_by = User::factory()->create();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);
        $dependency = Course::factory()->create();
        $course = Course::factory()->create([
            'training_id' => $training->id,
            'course_dependency_id' =>     $dependency->id,
            'created_by' => $created_by->id
        ]);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('create')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => 'Alpha Course',
            'training_id' => $training->id,
            'course_dependency_id' => $dependency->id,
            'created_by' => $created_by->id,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
            'price' => 111.11,
            'workload' => 40,
        ]);
        $data = $service->create($dto);

        Event::assertDispatched(
            CourseCreatedEvent::class,
            fn (CourseCreatedEvent $event) => $event->course->is($course)
        );
        $this->assertEquals($course->id, $data->id);
        $this->assertEquals($course->name, $data->name);
        $this->assertEquals($course->price, $data->price);
        $this->assertInstanceOf(Course::class, $course->dependency);
        $this->assertInstanceOf(Training::class, $course->training);
        $this->assertEquals($course->training->id, $data->training->id);
        $this->assertEquals($course->training->name, $data->training->name);
        $this->assertEquals($course->training->training_type, $data->training->training_type);
        $this->assertInstanceOf(Entity::class, $course->training->entity);
        $this->assertEquals($course->training->entity->id, $data->training->entity->id);
        $this->assertEquals($course->training->entity->name, $data->training->entity->name);
        $this->assertEquals($course->training->entity->logo, $data->training->entity->logo);
        $this->assertEquals($course->training->entity->created_at, $data->training->entity->created_at);
        $this->assertInstanceOf(User::class,$data->created_by_user);
        $this->assertEquals($course->created_by_user->id, $data->created_by_user->id);
        $this->assertEquals($course->created_by_user->name, $data->created_by_user->name);
        $this->assertEquals($course->created_by_user->user_doc, $data->created_by_user->user_doc);
    }

    #[Test]
    public function it_validates_if_course_dependency_exists_on_create()
    {
        $randomId = random_int(2,10);

        $training = Training::factory()->create();
        Course::factory()->create([
            'name' => 'Beta Course',
            'training_id' => $training->id,
            'course_dependency_id' => $randomId,
        ]);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('create');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);


        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => 'Alpha Course',
            'training_id' => $training->id,
            'course_dependency_id' => $randomId,
            'price' => 111.11,
            'workload' => 40,
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_if_training_exists_on_create()
    {
        $training = Training::factory()->create(['id' => 1]);
        $dependency = Course::factory()->create();
        Course::factory()->create([
            'training_id' => $training->id,
            'course_dependency_id' => $dependency->id,
        ]);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('create');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => 'Alpha Course',
            'training_id' => 9999,
            'course_dependency_id' => $dependency->id,
            'price' => 111.11,
            'workload' => 40,
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_if_user_exists_on_create()
    {
        $training = Training::factory()->create();
        $user = User::factory()->create();
        Course::factory()->create([
            'created_by' => $user->id,
        ]);
        $nonExistentUserId = User::max('id') + 1;

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('create');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => 'Alpha Course',
            'created_by' => $nonExistentUserId,
            'training_id' => $training->id,
            'course_dependency_id' => null,
            'price' => 111.11,
            'workload' => 40,
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_name_already_exists_create()
    {
        $courseName = 'Existent Course';
        Course::factory()->create(['name' => $courseName]);
        $training = Training::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('create');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => $courseName,
            'training_id' => $training->id,
            'course_dependency_id' => null,
            'price' => 111.11,
            'workload' => 40,
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_course_and_returns_correct_structure()
    {
        $course = Course::factory()->create();
        $course->name = 'Updated Course';
        $course->price = 11111;

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourseById')
            ->once()
            ->andReturn($course);
        $courseRepository->shouldReceive('update')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => 'Updated Course',
            'price' => 11111,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
        ]);
        $data = $service->update($dto, $course->id);

        $this->assertEquals($course->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
        $this->assertEquals($dto->price, $data->price);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $course = Course::factory()->create();
        $course->name = 'Updated Course';
        $course->price = 11111;

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourseById')
            ->once()
            ->andReturn($course);
        $courseRepository->shouldReceive('update')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => 'Updated Course',
            'price' => 11111,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
        ]);
        $data = $service->update($dto, $course->id);

        $this->assertEquals($course->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
        $this->assertEquals($dto->price, $data->price);
    }

    #[Test]
    public function it_validates_training_not_exists_update()
    {
        $randomId = random_int(2,10);

        Training::factory()->create(['id' => 1]);
        $course = Course::factory()->create([
            'id' => 1,
            'training_id' => 1,
        ]);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('update');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'training_id' => $randomId,
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());

        $this->expectException(ValidationException::class);
        $service->update($dto, $course->id);
    }

    #[Test]
    public function it_validates_dependency_not_exists_update()
    {
        $randomId = random_int(3,10);

        $course = Course::factory()->create(['id' => 1]);
        Course::factory()->create(['id' => 2]);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('create');

        $courseRepository->shouldNotReceive('update');
        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $dto = CourseServiceDTO::fromArray([
            'course_dependency_id' => $randomId,
        ]);

        $service = new CourseService($courseRepository, new CourseValidator());
        $this->expectException(ValidationException::class);
        $service->update($dto, $course->id);
    }

    #[Test]
    public function it_validates_name_already_exists_update()
    {
        $courseName = 'Existent Course';
        Course::factory()->create(['name' => $courseName]);
        $course = Course::factory()->create(['name' => 'New Course']);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('update');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => $courseName,
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $course->id);
    }

    #[Test]
    public function it_validates_if_user_exists_on_update()
    {
        $training = Training::factory()->create();
        $user = User::factory()->create();
        $course = Course::factory()->create([
            'created_by' => $user->id,
        ]);
        $nonExistentUserId = User::max('id') + 1;

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldNotReceive('update');

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());
        $dto = CourseServiceDTO::fromArray([
            'name' => 'Alpha Course',
            'created_by' => $nonExistentUserId,
            'training_id' => $training->id,
            'course_dependency_id' => null,
            'price' => 111.11
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $course->id);
    }

    #[Test]
    public function it_deletes_course()
    {
        $course = Course::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('delete')
            ->once()
            ->andReturnNull();
        $courseRepository->shouldReceive('getCourseById')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseRepositoryInterface::class, $courseRepository);

        $service = new CourseService($courseRepository, new CourseValidator());


        $service->delete($course->id);

    }

    #[Test]
    public function it_restores_a_deleted_course()
    {
        $course = Course::factory()->create();
        $course->delete();

        $service = new CourseService(app(CourseRepositoryInterface::class), new CourseValidator());
        $restored = $service->restore($course->id);

        $this->assertInstanceOf(Course::class, $restored);
        $this->assertFalse($restored->trashed());
        $this->assertNotSoftDeleted('courses', ['id' => $course->id]);
    }

    #[Test]
    public function it_throws_conflict_when_restoring_a_course_that_is_not_deleted()
    {
        $course = Course::factory()->create();

        $service = new CourseService(app(CourseRepositoryInterface::class), new CourseValidator());

        $this->expectException(ConflictHttpException::class);
        $service->restore($course->id);
    }

    #[Test]
    public function it_throws_conflict_when_restoring_a_course_whose_training_is_deleted()
    {
        $course = Course::factory()->create();
        $course->delete();
        $course->training()->first()->delete();

        $service = new CourseService(app(CourseRepositoryInterface::class), new CourseValidator());

        try {
            $service->restore($course->id);
            $this->fail('Expected ConflictHttpException was not thrown.');
        } catch (ConflictHttpException $e) {
            $this->assertSoftDeleted('courses', ['id' => $course->id]);
        }
    }

    #[Test]
    public function it_throws_model_not_found_when_restoring_an_unknown_course()
    {
        $service = new CourseService(app(CourseRepositoryInterface::class), new CourseValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->restore(999999);
    }


    #[Test]
    public function it_does_not_dispatch_azure_blob_delete_jobs_for_the_course_video_and_thumbnail_on_delete()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $course = Course::factory()->create([
            'video_path' => '/blobServices/default/containers/container/blobs/courses/1/video_intro_2026-01-01.mp4',
            'thumbnail_path' => '/blobServices/default/containers/container/blobs/courses/1/thumbnail_2026-01-01.png',
        ]);

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourseById')->once()->andReturn($course);
        $courseRepository->shouldReceive('delete')->once()->andReturnNull();

        $service = new CourseService($courseRepository, new CourseValidator());
        $service->delete($course->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function it_does_not_dispatch_azure_blob_delete_jobs_for_a_course_without_media()
    {
        Queue::fake();

        $course = Course::factory()->create();

        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourseById')->once()->andReturn($course);
        $courseRepository->shouldReceive('delete')->once()->andReturnNull();

        (new CourseService($courseRepository, new CourseValidator()))->delete($course->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    private function updateWith(Course $course, array $dtoData, callable $expectUpdate): void
    {
        $courseRepository = Mockery::mock(CourseRepositoryInterface::class);
        $courseRepository->shouldReceive('getCourseById')->once()->andReturn($course);
        $courseRepository->shouldReceive('update')->once()->withArgs($expectUpdate)->andReturn($course);

        (new CourseService($courseRepository, new CourseValidator()))
            ->update(CourseServiceDTO::fromArray($dtoData), $course->id);
    }

    #[Test]
    public function it_deletes_the_thumbnail_blob_and_leaves_the_column_to_the_webhook_when_remove_thumbnail_is_true()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $course = Course::factory()->create([
            'thumbnail_path' => '/blobServices/default/containers/container/blobs/courses/1/thumbnail_2026-01-01.png',
        ]);

        $this->updateWith(
            $course,
            ['remove_thumbnail' => true, 'workload' => 5],
            fn ($dto) => !$dto->has('thumbnail_path') && !$dto->has('remove_thumbnail') && $dto->has('workload')
        );

        Queue::assertPushed(AzureBlobDeleteJob::class, 1);
        Queue::assertPushed(AzureBlobDeleteJob::class, function (AzureBlobDeleteJob $job) {
            $dto = (new \ReflectionProperty($job, 'dto'))->getValue($job);
            return $dto->blobPath === 'courses/1/thumbnail_2026-01-01.png' && $dto->disk === 'azure';
        });
    }

    #[Test]
    public function it_does_not_delete_the_thumbnail_blob_when_remove_thumbnail_is_false_or_omitted()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $course = Course::factory()->create([
            'thumbnail_path' => '/blobServices/default/containers/container/blobs/courses/1/thumbnail_2026-01-01.png',
        ]);

        $this->updateWith($course, ['remove_thumbnail' => false, 'workload' => 5], fn ($dto) => !$dto->has('thumbnail_path'));
        $this->updateWith($course, ['workload' => 5], fn ($dto) => !$dto->has('thumbnail_path'));

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function it_dispatches_nothing_when_remove_thumbnail_is_true_but_the_course_has_no_thumbnail()
    {
        Queue::fake();

        $course = Course::factory()->create(['thumbnail_path' => null]);

        $this->updateWith($course, ['remove_thumbnail' => true], fn ($dto) => !$dto->has('thumbnail_path'));

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function it_deletes_the_video_intro_blob_and_leaves_the_column_to_the_webhook_when_remove_video_intro_is_true()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $course = Course::factory()->create([
            'video_path' => '/blobServices/default/containers/container/blobs/courses/1/video_intro_2026-01-01.mp4',
        ]);

        $this->updateWith(
            $course,
            ['remove_video_intro' => true, 'workload' => 5],
            fn ($dto) => !$dto->has('video_path') && !$dto->has('remove_video_intro') && $dto->has('workload')
        );

        Queue::assertPushed(AzureBlobDeleteJob::class, 1);
        Queue::assertPushed(AzureBlobDeleteJob::class, function (AzureBlobDeleteJob $job) {
            $dto = (new \ReflectionProperty($job, 'dto'))->getValue($job);
            return $dto->blobPath === 'courses/1/video_intro_2026-01-01.mp4' && $dto->disk === 'azure';
        });
    }

    #[Test]
    public function it_does_not_delete_the_video_intro_blob_when_remove_video_intro_is_false_or_omitted()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $course = Course::factory()->create([
            'video_path' => '/blobServices/default/containers/container/blobs/courses/1/video_intro_2026-01-01.mp4',
        ]);

        $this->updateWith($course, ['remove_video_intro' => false, 'workload' => 5], fn ($dto) => !$dto->has('video_path'));
        $this->updateWith($course, ['workload' => 5], fn ($dto) => !$dto->has('video_path'));

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function it_dispatches_nothing_when_remove_video_intro_is_true_but_the_course_has_no_video()
    {
        Queue::fake();

        $course = Course::factory()->create(['video_path' => null]);

        $this->updateWith($course, ['remove_video_intro' => true], fn ($dto) => !$dto->has('video_path'));

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function it_removes_thumbnail_and_video_intro_independently_in_the_same_update()
    {
        Queue::fake();
        config([
            'filesystems.disks.azure.container' => 'container',
            'filesystems.disks.azure_public.container' => 'container-public',
        ]);

        $course = Course::factory()->create([
            'thumbnail_path' => '/blobServices/default/containers/container-public/blobs/courses/1/thumbnail_2026-01-01.png',
            'video_path' => '/blobServices/default/containers/container/blobs/courses/1/video_intro_2026-01-01.mp4',
        ]);

        $this->updateWith(
            $course,
            ['remove_thumbnail' => true, 'remove_video_intro' => true],
            fn ($dto) => !$dto->has('thumbnail_path') && !$dto->has('video_path')
        );

        Queue::assertPushed(AzureBlobDeleteJob::class, 2);
        Queue::assertPushed(AzureBlobDeleteJob::class, function (AzureBlobDeleteJob $job) {
            $dto = (new \ReflectionProperty($job, 'dto'))->getValue($job);
            return $dto->blobPath === 'courses/1/thumbnail_2026-01-01.png' && $dto->disk === 'azure_public';
        });
        Queue::assertPushed(AzureBlobDeleteJob::class, function (AzureBlobDeleteJob $job) {
            $dto = (new \ReflectionProperty($job, 'dto'))->getValue($job);
            return $dto->blobPath === 'courses/1/video_intro_2026-01-01.mp4' && $dto->disk === 'azure';
        });
    }

    #[Test]
    public function it_ignores_the_remove_flags_when_the_saved_media_is_not_a_known_blob()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $course = Course::factory()->create([
            'thumbnail_path' => 'https://elsewhere.example/img.png',
            'video_path' => 'https://vimeo.example/123',
        ]);

        $this->updateWith(
            $course,
            ['remove_thumbnail' => true, 'remove_video_intro' => true],
            fn ($dto) => !$dto->has('thumbnail_path') && !$dto->has('video_path')
        );

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }
}
