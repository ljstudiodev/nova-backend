<?php

namespace Controller;

use App\Models\Exam;
use App\DTO\Response\MostAcquiredCoursesResponseDTO;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\Training;
use App\Models\User;
use App\Services\Contracts\Course\CourseServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_course_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $courseToDependency = Course::factory()->create();

        $course = Course::factory()->count(15)->create([
            'course_dependency_id' => $courseToDependency->id,
        ]);

        $node = Node::factory()->create(['course_id' => $course->first()->id]);
        Lesson::factory()->create(['node_id' => $node->id]);
        $course->first()->users()->attach(User::factory()->create()->id);

        $withCount = Course::with(['training.entity', 'dependency', 'created_by_user.roles', 'supervisor.roles', 'instructor.roles', 'nodes.exam', 'nodes.examActive', 'exam', 'examActive'])->withCount('lessons')->whereIn('id', $course->take(10)->pluck('id'))->orderBy('id')->get();
        $paginated = new LengthAwarePaginator($withCount, 10,10,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/courses/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'price',
                    'dependency',
                    'training',
                    'nodes',
                    'lessons_count',
                    'created_by',
                    'instructor',
                    'supervisor',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $course) {
            $this->assertIsInt($course['id']);
            $this->assertIsString($course['name']);
            $this->assertTrue(is_array($course['dependency']) || is_null($course['dependency']));

            $this->assertIsArray($course['training']);
            $this->assertArrayHasKey('id', $course['training']);
            $this->assertArrayHasKey('name', $course['training']);
            $this->assertArrayHasKey('training_type', $course['training']);
            $this->assertArrayHasKey('entity_id', $course['training']);

            $this->assertIsArray($course['nodes']);
            foreach ($course['nodes'] as $node) {
                $this->assertArrayHasKey('id', $node);
                $this->assertArrayHasKey('name', $node);
                $this->assertArrayHasKey('order', $node);
                $this->assertArrayHasKey('created_at', $node);
                $this->assertArrayHasKey('updated_at', $node);
            }

            $this->assertIsArray($course['created_by']);
            $this->assertArrayHasKey('id', $course['created_by']);
            $this->assertArrayHasKey('name', $course['created_by']);
            $this->assertArrayHasKey('email', $course['created_by']);
            $this->assertArrayHasKey('phone', $course['created_by']);
            $this->assertArrayHasKey('created_at', $course['created_by']);
            $this->assertArrayHasKey('updated_at', $course['created_by']);

            $this->assertIsArray($course['instructor']);
            $this->assertArrayHasKey('id', $course['instructor']);
            $this->assertArrayHasKey('name', $course['instructor']);
            $this->assertArrayHasKey('email', $course['instructor']);
            $this->assertArrayHasKey('phone', $course['instructor']);
            $this->assertArrayHasKey('created_at', $course['instructor']);
            $this->assertArrayHasKey('updated_at', $course['instructor']);

            $this->assertIsArray($course['supervisor']);
            $this->assertArrayHasKey('id', $course['supervisor']);
            $this->assertArrayHasKey('name', $course['supervisor']);
            $this->assertArrayHasKey('email', $course['supervisor']);
            $this->assertArrayHasKey('phone', $course['supervisor']);
            $this->assertArrayHasKey('created_at', $course['supervisor']);
            $this->assertArrayHasKey('updated_at', $course['supervisor']);

            $this->assertIsInt($course['lessons_count']);
            $this->assertArrayHasKey('name', $course['created_by']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($course->take(8), 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson('/api/courses/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_courses_list_by_one_training_id()
    {
        $user = $this->authenticatedUser();
        $training = Training::factory()->create();
        $courseFiltered = Course::factory()->create(['training_id' => $training->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?training_id=$training->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($courseFiltered->training_id, $json[0]['training']['id']);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_training_id()
    {
        $user = $this->authenticatedUser();
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?training_id[]=$training1->id&training_id[]=$training2->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($course1->training_id, $json[0]['training']['id']);
        $this->assertEquals($course2->training_id, $json[1]['training']['id']);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_training_id()
    {
        $user = $this->authenticatedUser();
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('list');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson("/api/courses/list?training_id[]=$training1->name&training_id[]=$training2->name", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The training id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_courses_list_by_one_dependency_id()
    {
        $user = $this->authenticatedUser();
        $dependency = Course::factory()->create();
        $courseFiltered = Course::factory()->create(['course_dependency_id' => $dependency->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?course_dependency_id=$dependency->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($courseFiltered->course_dependency_id, $json[0]['dependency']['id']);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_dependencies_id()
    {
        $user = $this->authenticatedUser();
        $dependency1 = Course::factory()->create();
        $dependency2 = Course::factory()->create();
        $course1 = Course::factory()->create(['course_dependency_id' => $dependency1->id]);
        $course2 = Course::factory()->create(['course_dependency_id' => $dependency2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?course_dependency_id[]=$dependency1->id&course_dependency_id[]=$dependency2->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($course1->course_dependency_id, $json[0]['dependency']['id']);
        $this->assertEquals($course2->course_dependency_id, $json[1]['dependency']['id']);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_dependency_id()
    {
        $user = $this->authenticatedUser();
        $dependency1 = Course::factory()->create();
        $dependency2 = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('list');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson("/api/courses/list?course_dependency_id[]=$dependency1->name&course_dependency_id[]=$dependency2->name", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The course dependency id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_courses_list_by_one_entity_id()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create(['entity_id' => $entity->id]);
        $courseFiltered = Course::factory()->create(['training_id' => $training->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?entity_id=$entity->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($courseFiltered->training->entity_id, $json[0]['training']['entity_id']);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_entities_id()
    {
        $user = $this->authenticatedUser();
        $entity1 = Entity::factory()->create();
        $entity2 = Entity::factory()->create();
        $training1 = Training::factory()->create(['entity_id' => $entity1->id]);
        $training2 = Training::factory()->create(['entity_id' => $entity2->id]);
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?entity_id[]=$entity1->id&entity_id[]=$entity2->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($course1->training->entity_id, $json[0]['training']['entity_id']);
        $this->assertEquals($course2->training->entity_id, $json[1]['training']['entity_id']);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_entity_id()
    {
        $user = $this->authenticatedUser();
        $entity1 = Course::factory()->create();
        $entity2 = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('list');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson("/api/courses/list?entity_id[]=$entity1->name&entity_id[]=$entity2->name", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The entity id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_courses_list_by_one_created_by()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $courseFiltered = Course::factory()->create(['created_by' => $mockUser->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?created_by=$mockUser->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($courseFiltered->created_by, $json[0]['created_by']['id']);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_created_by()
    {
        $user = $this->authenticatedUser();
        $mockUser1 = User::factory()->create();
        $mockUser2 = User::factory()->create();
        $course1 = Course::factory()->create(['created_by' => $mockUser1->id]);
        $course2 = Course::factory()->create(['created_by' => $mockUser2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 10,8,1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?created_by[]=$mockUser1->id&created_by[]=$mockUser2->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($course1->created_by, $json[0]['created_by']['id']);
        $this->assertEquals($course2->created_by, $json[1]['created_by']['id']);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_created_by()
    {
        $user = $this->authenticatedUser();
        $mockUser1 = User::factory()->create();
        $mockUser2 = User::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('list');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson("/api/courses/list?created_by[]=$mockUser1->name&created_by[]=$mockUser2->name", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The created by must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_courses_list_by_one_instructor_id()
    {
        $user = $this->authenticatedUser();
        $instructor = User::factory()->create();
        $courseFiltered = Course::factory()->create(['instructor_id' => $instructor->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 1, 10, 1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?instructor_id=$instructor->id", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_instructor_id()
    {
        $user = $this->authenticatedUser();
        $instructor1 = User::factory()->create();
        $instructor2 = User::factory()->create();
        $course1 = Course::factory()->create(['instructor_id' => $instructor1->id]);
        $course2 = Course::factory()->create(['instructor_id' => $instructor2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 2, 10, 1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?instructor_id[]=$instructor1->id&instructor_id[]=$instructor2->id", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_instructor_id()
    {
        $user = $this->authenticatedUser();
        $instructor1 = User::factory()->create();
        $instructor2 = User::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('list');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson("/api/courses/list?instructor_id[]=$instructor1->name&instructor_id[]=$instructor2->name", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The instructor id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_courses_list_by_one_supervisor_id()
    {
        $user = $this->authenticatedUser();
        $supervisor = User::factory()->create();
        $courseFiltered = Course::factory()->create(['supervisor_id' => $supervisor->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$courseFiltered], 1, 10, 1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?supervisor_id=$supervisor->id", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
    }

    #[Test]
    public function it_filters_courses_list_by_multiple_supervisor_id()
    {
        $user = $this->authenticatedUser();
        $supervisor1 = User::factory()->create();
        $supervisor2 = User::factory()->create();
        $course1 = Course::factory()->create(['supervisor_id' => $supervisor1->id]);
        $course2 = Course::factory()->create(['supervisor_id' => $supervisor2->id]);
        Course::factory()->create();

        $paginated = new LengthAwarePaginator([$course1, $course2], 2, 10, 1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/list?supervisor_id[]=$supervisor1->id&supervisor_id[]=$supervisor2->id", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_supervisor_id()
    {
        $user = $this->authenticatedUser();
        $supervisor1 = User::factory()->create();
        $supervisor2 = User::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('list');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson("/api/courses/list?supervisor_id[]=$supervisor1->name&supervisor_id[]=$supervisor2->name", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The supervisor id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_keeps_the_filters_sent_by_a_trainer_on_list()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value, ['tenant_id' => Tenant::factory()->create()->id]);
        $otherUser = User::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->instructor_id == $otherUser->id
                && $dto->supervisor_id === null
                && $dto->created_by === null)
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(CourseServiceInterface::class, $courseService);

        // O Trainer segue a regra do Student: o escopo e o de tenant/customer, sem restringir aos proprios cursos
        $this->actingAs($trainer)->getJson("/api/courses/list?instructor_id=$otherUser->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(200);
    }

    #[Test]
    public function it_does_not_force_created_by_for_non_trainer_on_list()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $courseFiltered = Course::factory()->create(['created_by' => $mockUser->id]);

        $paginated = new LengthAwarePaginator([$courseFiltered], 10, 8, 1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->created_by === $mockUser->id)
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson("/api/courses/list?created_by=$mockUser->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
    }

    #[Test]
    #[DataProvider('activeOnlyRoles')]
    public function it_forces_is_active_true_for_restricted_roles_on_list(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->is_active === true)
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        // Student/Director/Manager não conseguem ver curso inativo, mesmo pedindo explicitamente —
        // prepareForValidation sempre sobrescreve com true.
        $response = $this->actingAs($user)->getJson('/api/courses/list?is_active=0', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
    }

    #[Test]
    public function it_lets_developer_filter_courses_list_by_tenant_id(): void
    {
        $developer = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->tenant_id === $tenant->id)
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($developer)->getJson("/api/courses/list?tenant_id=$tenant->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(200);
    }

    #[Test]
    #[DataProvider('tenantScopedRoles')]
    public function it_forces_own_tenant_id_for_non_admin_roles_on_list(string $role): void
    {
        Tenant::factory()->create(['is_default' => true]);
        $user = User::factory()->withRole($role)->create();
        $otherTenant = Tenant::factory()->create();

        $this->assertNotNull($user->tenant_id);

        // O tenant_id e o alcance enviados sao sempre sobrescritos pelos do proprio usuario.
        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->tenant_id === $user->tenant_id
                && $dto->content_visibility === ($role === RoleNames::DIRECTOR->value ? 'whole_tenant' : 'own_customer'))
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($user)->getJson("/api/courses/list?tenant_id=$otherTenant->id&content_visibility=whole_tenant", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(200);
    }

    public static function tenantScopedRoles(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'trainer'  => [RoleNames::TRAINER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }

    #[Test]
    public function it_returns_empty_list_when_filtering_courses_by_nonexistent_tenant_id(): void
    {
        // tenant_id deixou de ter regra exists (aceita inteiro ou array de inteiros): id inexistente so nao casa com nada.
        $developer = $this->authenticatedUser();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->tenant_id === 999999)
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($developer)->getJson('/api/courses/list?tenant_id=999999', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(200);
    }

    #[Test]
    public function it_fails_filters_courses_list_by_non_integer_tenant_id(): void
    {
        $developer = $this->authenticatedUser();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('list');
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($developer)->getJson('/api/courses/list?tenant_id=abc', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(422);
    }

    #[Test]
    public function it_does_not_force_is_active_for_non_restricted_role_on_list(): void
    {
        $user = $this->authenticatedUser(); // Developer — não sofre o merge

        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->is_active === null)
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson('/api/courses/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
    }

    #[Test]
    public function it_allows_non_restricted_role_to_explicitly_filter_by_is_active_on_list(): void
    {
        $user = $this->authenticatedUser(); // Developer — não sofre o merge

        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->is_active === false)
            ->andReturn($paginated);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->getJson('/api/courses/list?is_active=0', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
    }

    public static function activeOnlyRoles(): array
    {
        return [
            'student'  => [RoleNames::STUDENT->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    #[Test]
    public function it_gets_most_acquired_courses(){
        $user = $this->authenticatedUser();

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();
        $course4 = Course::factory()->create();

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        $user1->courses()->attach($course1->id, [
            'created_at' => now()->startOfMonth(),
            'payment_id' => Payment::factory()->create()->id,

        ]);
        $user1->courses()->attach($course3->id, [
            'created_at' => now()->startOfMonth(),
            'payment_id' => Payment::factory()->create()->id
        ]);
        $user1->courses()->attach($course4->id, [
            'created_at' => now()->addYear(),
            'payment_id' => Payment::factory()->create()->id
        ]);
        $user1->courses()->attach($course2->id, [
            'created_at' => now()->startOfMonth(),
            'payment_id' => Payment::factory()->create()->id
        ]);

        $user2->courses()->attach($course1->id, [
            'created_at' => now()->startOfMonth(),
            'payment_id' => Payment::factory()->create()->id
        ]);
        $user2->courses()->attach($course2->id, [
            'created_at' => now()->startOfMonth(),
            'payment_id' => Payment::factory()->create()->id
        ]);

        $user3->courses()->attach($course1->id, [
            'created_at' => now()->startOfMonth(),
            'payment_id' => Payment::factory()->create()->id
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

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('getMostAcquiredCourses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(CourseServiceInterface::class, $courseService);


        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/most-acquired-courses?time_range=month", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $items = $response->json()['data'];

        $this->assertCount(3, $items);

        $this->assertEquals($course1->id, $items[0]['id']);
        $this->assertEquals(3, $items[0]['courses_acquired']);

        $this->assertEquals($course2->id, $items[1]['id']);
        $this->assertEquals(2, $items[1]['courses_acquired']);

        $this->assertEquals($course3->id, $items[2]['id']);
        $this->assertEquals(1, $items[2]['courses_acquired']);
    }

    #[Test]
    public function it_returns_correct_data_types_for_course_find_by_id()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('show')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertTrue(is_int($json['dependency']) || is_null($json['dependency']));
        $this->assertIsArray($json['training']);
        $this->assertArrayHasKey('id', $json['training']);
        $this->assertArrayHasKey('name', $json['training']);
        $this->assertArrayHasKey('training_type', $json['training']);
        $this->assertArrayHasKey('entity_id', $json['training']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_course_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/courses/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_course_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        Training::factory()->create(['id' => 1]);
        User::factory()->create(['id' => 5]);
        $course = Course::factory()->create(['id' => 1]);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('create')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson('/api/courses/create', [
            'name' => 'New Course',
            'training_id' => 1,
            'created_by' => 5,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
            'course_dependency_id' => 1,
            'price' => 16025,
            'workload' => 40,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'price',
                'dependency',
                'training',
                'created_at',
                'updated_at'
            ]
        ]);
        $response->assertJsonFragment(['name' => $course->name]);

        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertTrue(is_array($json['dependency']) || is_null($json['dependency']));
        $this->assertIsArray($json['training']);
        $this->assertArrayHasKey('id', $json['training']);
        $this->assertArrayHasKey('name', $json['training']);
        $this->assertArrayHasKey('training_type', $json['training']);
        $this->assertArrayHasKey('entity_id', $json['training']);
        $this->assertIsArray($json['created_by']);
        $this->assertArrayHasKey('id', $json['created_by']);
        $this->assertArrayHasKey('name', $json['created_by']);
    }

    #[Test]
    public function it_validates_required_fields()
    {
        $user = $this->authenticatedUser();
        Course::factory()->create(['id' => 1]);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('create');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->postJson('/api/courses/create', [
            'course_dependency_id' => 1,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_training_not_exists_create()
    {
        Training::factory()->create(['id' => 1]);
        $created_by = User::factory()->create();
        $instructor = User::factory()->create();
        $supervisor = User::factory()->create();
        $user = $this->authenticatedUser();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('create');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->postJson('/api/courses/create', [
            'name' => 'New Course',
            'training_id' => 2,
            'price' => 16025,
            'workload' => 40,
            'created_by' => $created_by->id,
            'instructor_id' => $instructor->id,
            'supervisor_id' => $supervisor->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('training_id'), $json['message']);
    }

    #[Test]
    public function it_overrides_invalid_created_by_with_authenticated_user_on_create()
    {
        $training = Training::factory()->create();
        $instructor = User::factory()->create();
        $supervisor = User::factory()->create();
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($user) {
                return $dto->created_by === $user->id;
            })
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        // created_by inexistente é ignorado — prepareForValidation sempre sobrescreve com Auth::id()
        $response = $this->actingAs($user)->postJson('/api/courses/create', [
            'name' => 'New Course',
            'training_id' => $training->id,
            'price' => 16025,
            'workload' => 40,
            'created_by' => 999999,
            'instructor_id' => $instructor->id,
            'supervisor_id' => $supervisor->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_validates_dependency_not_exists_create()
    {
        $course = Course::factory()->create();
        $created_by = User::factory()->create();
        $training = Training::factory()->create();

        $user = $this->authenticatedUser();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('create');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->postJson('/api/courses/create', [
            'name' => 'New Course',
            'training_id' => $training->id,
            'course_dependency_id' => $course->id + 1,
            'created_by' => $created_by->id,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
            'price' => 16025,
            'workload' => 40,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('course_dependency_id'), $json['message']);
    }

    #[Test]
    public function it_validates_name_already_exists_create()
    {
        Training::factory()->create(['id' => 1]);
        $existingCourse = Course::factory()->create(['name' => 'New Course']);
        $created_by = User::factory()->create();
        $user = $this->authenticatedUser();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('create');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->postJson('/api/courses/create', [
            'name' => 'New Course',
            'training_id' => 1,
            'price' => 16025,
            'workload' => 40,
            'created_by' => $created_by->id,
            'instructor_id' => $existingCourse->instructor_id,
            'supervisor_id' => $existingCourse->supervisor_id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('name'), $json['message']);
    }

    #[Test]
    public function it_updates_course_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $course->name = 'Updated Course';
        $course->price = 11111;

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('update')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Updated Course',
            'price' => 11111,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'price',
                'dependency',
                'training',
                'created_at',
                'updated_at'
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Updated Course', $json['name']);
        $this->assertEquals(11111, $json['price']);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $course->name = 'Updated Course';
        $course->price = 111.11;

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('update')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Updated Name',
            'price' => 11111,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => 'Updated Course']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Updated Course', $json['name']);
    }

    #[Test]
    public function it_validates_training_not_exists_update()
    {
        $training = Training::factory()->create(['id' => 1]);
        $course = Course::factory()->create([
            'id' => 1,
            'training_id' => $training->id,
        ]);
        $user = $this->authenticatedUser();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('update');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'training_id' => 2,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('training_id'), $json['message']);
    }

    #[Test]
    public function it_validates_dependency_not_exists_update()
    {
        $course = Course::factory()->create(['id' => 2]);
        Course::factory()->create(['id' => 1]);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('update');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'course_dependency_id' => 3,
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('course_dependency_id'), $json['message']);
    }

    #[Test]
    public function it_validates_name_already_exists_update()
    {
        Course::factory()->create(['name' => 'Existent Course']);
        $course = Course::factory()->create(['name' => 'New Course']);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('update');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Existent Course',
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('name'), $json['message']);
    }

    #[Test]
    public function it_deletes_course_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('delete')
            ->once();

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->deleteJson("/api/courses/{$course->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_restores_course_and_returns_200_with_the_restored_course()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $course->delete();

        $restored = Course::with(['training.entity', 'dependency', 'created_by_user.roles', 'supervisor.roles', 'instructor.roles', 'nodes.exam', 'nodes.examActive', 'exam', 'examActive'])
            ->withCount('lessons')
            ->withTrashed()
            ->find($course->id);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('restore')
            ->once()
            ->with($course->id)
            ->andReturn($restored);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)->postJson("/api/courses/{$course->id}/restore", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $course->id);
        $response->assertJsonPath('data.name', $course->name);
    }

    #[Test]
    public function it_denies_restore_of_a_course_for_a_trainer_that_is_not_the_instructor()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => User::factory()->create()->id]);
        $course->delete();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('restore');
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($trainer)->postJson("/api/courses/{$course->id}/restore", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(403);
    }

    #[Test]
    public function it_denies_restore_of_a_course_for_a_student()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $course->delete();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('restore');
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($student)->postJson("/api/courses/{$course->id}/restore", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(403);
    }

    #[Test]
    public function it_returns_404_when_restoring_an_unknown_course()
    {
        $user = $this->authenticatedUser();

        $this->actingAs($user)->postJson('/api/courses/999999/restore', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(404);
    }

    #[Test]
    public function it_allows_trainer_to_update_own_course_without_instructor_or_supervisor_id()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $course->name = 'Trainer Updated';

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('update')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        // Trainer não pode enviar instructor_id/supervisor_id no update — regra prohibited.
        $response = $this->actingAs($trainer)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Trainer Updated',
            'price' => 50.00,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_prohibits_instructor_id_for_trainer_on_update()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('update');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($trainer)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Trainer Updated',
            'instructor_id' => $trainer->id,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals('The instructor id field must be missing.', $response->json()['data']['message']);
    }

    #[Test]
    public function it_prohibits_supervisor_id_for_trainer_on_update()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('update');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($trainer)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Trainer Updated',
            'supervisor_id' => $trainer->id,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals('The supervisor id field must be missing.', $response->json()['data']['message']);
    }

    #[Test]
    public function it_allows_update_when_non_trainer_sends_any_instructor_id()
    {
        $user = $this->authenticatedUser(); // Developer — authorize() retorna true sempre
        $otherInstructor = User::factory()->create();
        $course = Course::factory()->create();
        $course->instructor_id = $otherInstructor->id;

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('update')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Dev Updated',
            'price' => 80.00,
            'instructor_id' => $otherInstructor->id,
            'supervisor_id' => $course->supervisor_id,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_denies_update_when_trainer_is_not_the_course_instructor()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $otherTrainer = User::factory()->create();
        $course = Course::factory()->create(['instructor_id' => $otherTrainer->id]);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('update');
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($trainer)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Attempted Update',
            'price' => 50.00,
            'supervisor_id' => $course->supervisor_id,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_injects_instructor_id_supervisor_id_and_created_by_for_trainer_on_create()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $training = Training::factory()->create();
        $otherSupervisor = User::factory()->create();
        $course = Course::factory()->make([
            'instructor_id' => $trainer->id,
            'created_by' => $trainer->id,
            'supervisor_id' => $trainer->id,
        ]);
        $course->id = 1;

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->instructor_id === $trainer->id
                && $dto->supervisor_id === $trainer->id
                && $dto->created_by === $trainer->id)
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        // Trainer não consegue enviar instructor_id/supervisor_id/created_by de outra pessoa —
        // prepareForValidation sempre sobrescreve os três com Auth::id().
        $response = $this->actingAs($trainer)->postJson('/api/courses/create', [
            'name' => 'Trainer Course',
            'training_id' => $training->id,
            'supervisor_id' => $otherSupervisor->id,
            'price' => 9990,
            'workload' => 40,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertEquals($trainer->id, $json['created_by']['id']);
    }

    #[Test]
    public function it_does_not_inject_instructor_id_for_non_trainer_on_create()
    {
        $user = $this->authenticatedUser(); // Developer — não sofre o merge
        $training = Training::factory()->create();
        $instructor = User::factory()->create();
        $supervisor = User::factory()->create();
        $course = Course::factory()->make([
            'instructor_id' => $instructor->id,
            'created_by' => $user->id,
            'supervisor_id' => $supervisor->id,
        ]);
        $course->id = 2;

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('create')
            ->once()
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->withoutExceptionHandling();
        // Developer envia instructor_id explicitamente e ele é respeitado
        $response = $this->actingAs($user)->postJson('/api/courses/create', [
            'name' => 'Developer Course',
            'training_id' => $training->id,
            'instructor_id' => $instructor->id,
            'created_by' => $user->id,
            'supervisor_id' => $supervisor->id,
            'price' => 9990,
            'workload' => 40,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertEquals($user->id, $json['created_by']['id']);
    }

    #[Test]
    public function it_resolves_supervisor_id_via_manager_for_trainer_with_customer_on_create()
    {
        $customer = Customer::factory()->create();
        $manager = User::factory()->create(['customer_id' => $customer->id]);
        $manager->assignRole(RoleNames::MANAGER->value);

        $trainer = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => null]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $training = Training::factory()->create();
        $course = Course::factory()->make([
            'instructor_id' => $trainer->id,
            'created_by' => $trainer->id,
            'supervisor_id' => $manager->id,
        ]);
        $course->id = 1;

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->instructor_id === $trainer->id
                && $dto->supervisor_id === $manager->id
                && $dto->created_by === $trainer->id)
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        // Trainer com customer_id cai no elseif de prepareForValidation e resolve
        // supervisor_id via ResolveCourseSupervisorAction (Manager do customer).
        $response = $this->actingAs($trainer)->postJson('/api/courses/create', [
            'name' => 'Trainer Course With Customer',
            'training_id' => $training->id,
            'price' => 9990,
            'workload' => 40,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_resolves_supervisor_id_via_director_for_trainer_with_tenant_on_create()
    {
        $tenant = Tenant::factory()->create();
        $director = User::factory()->create(['tenant_id' => $tenant->id]);
        $director->assignRole(RoleNames::DIRECTOR->value);

        $trainer = User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => null]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $training = Training::factory()->create();
        $course = Course::factory()->make([
            'instructor_id' => $trainer->id,
            'created_by' => $trainer->id,
            'supervisor_id' => $director->id,
        ]);
        $course->id = 1;

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->instructor_id === $trainer->id
                && $dto->supervisor_id === $director->id
                && $dto->created_by === $trainer->id)
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        // Trainer com tenant_id (sem customer_id) resolve supervisor_id via
        // ResolveCourseSupervisorAction (Director do tenant).
        $response = $this->actingAs($trainer)->postJson('/api/courses/create', [
            'name' => 'Trainer Course With Tenant',
            'training_id' => $training->id,
            'price' => 9990,
            'workload' => 40,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_to_create_course_when_trainer_customer_has_no_manager()
    {
        $customer = Customer::factory()->create();

        $trainer = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => null]);
        $trainer->assignRole(RoleNames::TRAINER->value);

        $training = Training::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('create');

        $this->app->instance(CourseServiceInterface::class, $courseService);

        // Customer sem nenhum Manager cadastrado: ResolveCourseSupervisorAction
        // retorna null e a regra required|integer barra com 422 (não estoura 500).
        $response = $this->actingAs($trainer)->postJson('/api/courses/create', [
            'name' => 'Trainer Course Without Manager',
            'training_id' => $training->id,
            'price' => 9990,
            'workload' => 40,
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/courses/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/courses/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/courses/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/courses/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/courses/1/restore', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    #[DataProvider('activeOnlyRoles')]
    public function it_denies_show_of_an_inactive_course_for_restricted_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create(['is_active' => false]);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('show');
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($user)
            ->getJson("/api/courses/{$course->id}", ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertStatus(403);
    }

    #[Test]
    #[DataProvider('activeOnlyRoles')]
    public function it_shows_a_default_tenant_course_to_users_of_another_tenant(string $role): void
    {
        $defaultTenant = Tenant::factory()->create(['is_default' => true]);
        $user = User::factory()->withRole($role)->create(['tenant_id' => Tenant::factory()->create()->id]);
        $course = Course::factory()->create([
            'instructor_id' => User::factory()->create(['tenant_id' => $defaultTenant->id, 'customer_id' => null])->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->getJson("/api/courses/{$course->id}", ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertSuccessful()
            ->assertJsonPath('data.id', $course->id);
    }

    #[Test]
    #[DataProvider('activeOnlyRoles')]
    public function it_hides_a_course_of_a_third_tenant_on_show(string $role): void
    {
        Tenant::factory()->create(['is_default' => true]);
        $user = User::factory()->withRole($role)->create(['tenant_id' => Tenant::factory()->create()->id]);
        $course = Course::factory()->create([
            'instructor_id' => User::factory()->create(['tenant_id' => Tenant::factory()->create()->id])->id,
            'is_active' => true,
        ]);

        // O tenant_id enviado pelo cliente nao pode ampliar o escopo
        $this->actingAs($user)
            ->getJson("/api/courses/{$course->id}?tenant_id={$course->instructor->tenant_id}", ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertStatus(404);
    }

    #[Test]
    public function it_returns_the_exam_in_the_course_show_response(): void
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => true]);

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('show')->once()->andReturn($course->load('exam'));
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)
            ->getJson("/api/courses/{$course->id}", ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
        $this->assertIsArray($response->json('data.exam'));
        $this->assertEquals($course->exam->id, $response->json('data.exam.id'));
    }

    #[Test]
    public function it_returns_null_exam_in_the_course_show_response_when_there_is_none(): void
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('show')->once()->andReturn($course->load('exam'));
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $response = $this->actingAs($user)
            ->getJson("/api/courses/{$course->id}", ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
        $this->assertNull($response->json('data.exam'));
    }

    #[Test]
    public function it_ignores_the_video_path_sent_by_the_client_on_course_update()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('update')
            ->once()
            ->with(Mockery::on(function ($dto) {
                return !array_key_exists('video_path', $dto->toArray())
                    && !$dto->has('thumbnail_path');
            }), $course->id)
            ->andReturn($course);

        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'name' => 'Updated Course',
            'instructor_id' => $course->instructor_id,
            'supervisor_id' => $course->supervisor_id,
            'video_path' => '/blobServices/default/containers/x/blobs/courses/999/video_intro_2026.mp4',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertSuccessful();
    }

    #[Test]
    public function it_forwards_remove_thumbnail_true_on_course_update()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('update')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto->remove_thumbnail === true), $course->id)
            ->andReturn($course);
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'remove_thumbnail' => true,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertSuccessful();
    }

    #[Test]
    public function it_ignores_a_thumbnail_path_sent_by_the_client_on_course_update()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('update')
            ->once()
            ->with(Mockery::on(fn ($dto) => !$dto->has('thumbnail_path') && !$dto->has('remove_thumbnail')), $course->id)
            ->andReturn($course);
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'workload' => 4,
            'thumbnail_path' => '/blobServices/default/containers/y/blobs/courses/999/thumbnail_2026.png',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertSuccessful();
    }

    #[Test]
    public function it_rejects_a_non_boolean_remove_thumbnail_on_course_update()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('update');
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'remove_thumbnail' => 'maybe',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(422);
    }

    #[Test]
    public function it_forwards_remove_video_intro_true_on_course_update()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldReceive('update')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto->remove_video_intro === true && !$dto->has('remove_thumbnail')), $course->id)
            ->andReturn($course);
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'remove_video_intro' => true,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertSuccessful();
    }

    #[Test]
    public function it_rejects_a_non_boolean_remove_video_intro_on_course_update()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $courseService = Mockery::mock(CourseServiceInterface::class);
        $courseService->shouldNotReceive('update');
        $this->app->instance(CourseServiceInterface::class, $courseService);

        $this->actingAs($user)->patchJson("/api/courses/{$course->id}", [
            'remove_video_intro' => 'maybe',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(422);
    }
}
