<?php

namespace Service;

use App\Actions\Contracts\IsToCompleteCourseActionInterface;
use App\DTO\Service\User\UserProgressServiceDTO;
use App\Events\UserCourseCompletedEvent;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserProgress;
use App\Repositories\Contracts\User\UserProgressRepositoryInterface;
use App\Repositories\Implementation\User\UserProgressRepository;
use App\Services\Implementation\User\UserProgressService;
use App\Validators\User\UserProgressValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProgressServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_user_progress_list_and_default_paginate_qtd()
    {
        $userProgress = UserProgress::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($userProgress->take(10), 10,10,1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray([]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $k => $item) {
            $this->assertEquals($userProgress[$k]->id, $item['id']);
            $this->assertEquals($userProgress[$k]->user->id, $item['user']['id']);
            $this->assertEquals($userProgress[$k]->lesson->id, $item['lesson']['id']);
            $this->assertEquals($userProgress[$k]->is_completed, $item['is_completed']);
            $this->assertEquals($userProgress[$k]->completed_at, $item['completed_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        UserProgress::factory()->count(10)->create();
        $userProgress = UserProgress::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($userProgress->take(8), 10,8,1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['perPage' => 8]);
        $result = $service->list($dto);


        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_users_progress_by_one_user_id_list()
    {
        $mockUser = User::factory()->create();
        $userProgressFiltered = UserProgress::factory()->create(['user_id' => $mockUser->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$userProgressFiltered], 10,8,1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['user_id' => $mockUser->id]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($userProgressFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_users_progress_by_multiple_user_id_list()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $userProgress1 = UserProgress::factory()->create(['user_id' => $user1->id]);
        $userProgress2 = UserProgress::factory()->create(['user_id' => $user2->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$userProgress1, $userProgress2], 10,8,1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);
        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['user_id' => [$user1->id, $user2->id]]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($userProgress1->user->id, $json[0]['user']['id']);
        $this->assertEquals($userProgress2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_users_progress_by_user_id_list()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('getUserProgresses');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['user_id' => [$user1->name, $user2->name]]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_users_progress_by_one_lesson_id_list()
    {
        $lesson = Lesson::factory()->create();
        $lessonProgressFiltered = UserProgress::factory()->create(['lesson_id' => $lesson->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$lessonProgressFiltered], 10,8,1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['lesson_id' => $lesson->id]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($lessonProgressFiltered->lesson->id, $json[0]['lesson']['id']);
    }

    #[Test]
    public function it_filters_users_progress_by_multiple_lesson_id_list()
    {
        $lesson1 = Lesson::factory()->create();
        $lesson2 = Lesson::factory()->create();
        $userProgress1 = UserProgress::factory()->create(['lesson_id' => $lesson1->id]);
        $userProgress2 = UserProgress::factory()->create(['lesson_id' => $lesson2->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$userProgress1, $userProgress2], 10,8,1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['lesson_id' => [$lesson1->id, $lesson2->id]]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($userProgress1->lesson->id, $json[0]['lesson']['id']);
        $this->assertEquals($userProgress2->lesson->id, $json[1]['lesson']['id']);
    }

    #[Test]
    public function it_fails_filters_users_progress_by_lesson_id_list()
    {
        $lesson1 = Lesson::factory()->create();
        $lesson2 = Lesson::factory()->create();
        UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('getUserProgresses');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['lesson_id' => [$lesson1->name, $lesson2->name]]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The lesson id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_users_progress_by_one_tenant_id_list()
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $userProgressFiltered = UserProgress::factory()->create(['user_id' => $user->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$userProgressFiltered], 1, 10, 1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['tenant_id' => $tenant->id]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($userProgressFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_users_progress_by_multiple_tenant_id_list()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $user2 = User::factory()->create(['tenant_id' => $tenant2->id]);
        $userProgress1 = UserProgress::factory()->create(['user_id' => $user1->id]);
        $userProgress2 = UserProgress::factory()->create(['user_id' => $user2->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$userProgress1, $userProgress2], 2, 10, 1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['tenant_id' => [$tenant1->id, $tenant2->id]]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($userProgress1->user->id, $json[0]['user']['id']);
        $this->assertEquals($userProgress2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_users_progress_by_tenant_id_list()
    {
        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('getUserProgresses');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $dto = UserProgressServiceDTO::fromArray(['tenant_id' => ['not-an-integer', 'also-not']]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The tenant id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_user_progress_find_by_id()
    {
        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgressById')
            ->once()
            ->andReturn($userProgress);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);
        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $result = $service->show($userProgress->id);

        $this->assertEquals($userProgress->id, $result->id);
        $this->assertEquals($userProgress->user->id, $result->user->id);
        $this->assertEquals($userProgress->lesson->id, $result->lesson->id);
        $this->assertEquals($userProgress->is_completed, $result->is_completed);
        $this->assertEquals($userProgress->completed_at, $result->completed_at);
    }

    #[Test]
    public function it_returns_404_for_non_existent_user_progress_find_by_id()
    {
        $randomId = random_int(10000, 99999);

        UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgressById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_user_progress_and_returns_correct_structure()
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('create')
            ->once()
            ->andReturn($userProgress);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'lesson_id' => Lesson::factory()->create()->id,
            'is_completed' => false,
        ]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $result = $service->create($dto, $this->noopAction());

        $this->assertEquals($userProgress->id, $result->id);
        $this->assertEquals($userProgress->user->id, $result->user->id);
        $this->assertEquals($userProgress->lesson->id, $result->lesson->id);
        $this->assertEquals($userProgress->is_completed, $result->is_completed);
        $this->assertEquals($userProgress->completed_at, $result->completed_at);
    }

    #[Test]
    public function it_validates_user_id_not_exists_field_create()
    {
        UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('create');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto =  UserProgressServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'lesson_id' => 999,
            'is_completed' => false
        ]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $this->expectException(ValidationException::class);
        $service->create($dto, $this->noopAction());
    }

    #[Test]
    public function it_validates_lesson_id_not_exists_field_create()
    {
        UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('create');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto =  UserProgressServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'lesson_id' => 999,
            'is_completed' => false
        ]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $this->expectException(ValidationException::class);
        $service->create($dto, $this->noopAction());
    }

    #[Test]
    public function it_validates_user_progress_user_id_and_lesson_id_already_exists_create()
    {
        $mockUser = User::factory()->create();
        $lesson = Lesson::factory()->create();

        UserProgress::factory()->create([
            'user_id' => $mockUser->id,
            'lesson_id' => $lesson->id,
        ]);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('create');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto =  UserProgressServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'lesson_id' => $lesson->id,
            'is_completed' => false
        ]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $this->expectException(ValidationException::class);
        $service->create($dto, $this->noopAction());
    }

    #[Test]
    public function it_updates_user_progress_and_returns_correct_structure()
    {
        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgressById')
            ->once()
            ->andReturn($userProgress);
        $userProgressRepository->shouldReceive('update')
            ->once()
            ->andReturn($userProgress);

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray([
            'lesson_id' => Lesson::factory()->create()->id,
        ]);

        $action = Mockery::mock(IsToCompleteCourseActionInterface::class)->shouldIgnoreMissing();

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $result = $service->update($dto, $userProgress->id, $action);

        $this->assertEquals($userProgress->id, $result->id);
        $this->assertEquals($userProgress->user->id, $result->user->id);
        $this->assertEquals($userProgress->lesson->id, $result->lesson->id);
        $this->assertEquals($userProgress->is_completed, $result->is_completed);
        $this->assertEquals($userProgress->completed_at, $result->completed_at);
    }

    #[Test]
    public function it_dispatches_user_course_completed_event_when_action_says_course_is_complete()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgressById')
            ->once()
            ->andReturn($userProgress);
        $userProgressRepository->shouldReceive('update')
            ->once()
            ->andReturn($userProgress);

        $dto = UserProgressServiceDTO::fromArray([
            'lesson_id' => $userProgress->lesson_id,
        ]);

        $action = Mockery::mock(IsToCompleteCourseActionInterface::class);
        $action->shouldReceive('courseCompleteInUserProgress')
            ->once()
            ->andReturn(true);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $service->update($dto, $userProgress->id, $action);

        Event::assertDispatched(UserCourseCompletedEvent::class, function (UserCourseCompletedEvent $event) use ($userProgress) {
            return $event->userId === $userProgress->user_id
                && $event->course_id === $userProgress->lesson->node->course_id;
        });
    }

    #[Test]
    public function it_does_not_dispatch_user_course_completed_event_when_action_says_course_is_not_complete()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgressById')
            ->once()
            ->andReturn($userProgress);
        $userProgressRepository->shouldReceive('update')
            ->once()
            ->andReturn($userProgress);

        $dto = UserProgressServiceDTO::fromArray([
            'lesson_id' => $userProgress->lesson_id,
        ]);

        $action = Mockery::mock(IsToCompleteCourseActionInterface::class);
        $action->shouldReceive('courseCompleteInUserProgress')
            ->once()
            ->andReturn(false);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $service->update($dto, $userProgress->id, $action);

        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }

    #[Test]
    public function it_validates_user_id_not_exists_field_update()
    {
        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('update');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto =  UserProgressServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'lesson_id' => 999,
            'is_completed' => false
        ]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $this->expectException(ValidationException::class);
        $service->update($dto, $userProgress->id, $this->noopAction());
    }

    #[Test]
    public function it_validates_lesson_id_not_exists_field_update()
    {
        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('update');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto =  UserProgressServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'lesson_id' => 999,
            'is_completed' => false
        ]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $this->expectException(ValidationException::class);
        $service->update($dto, $userProgress->id, $this->noopAction());
    }

    #[Test]
    public function it_validates_user_progress_user_id_and_lesson_id_already_exists_update()
    {
        $mockUser = User::factory()->create();
        $lesson = Lesson::factory()->create();

        $userProgress = UserProgress::factory()->create([
            'user_id' => $mockUser->id,
            'lesson_id' => $lesson->id,
        ]);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('update');

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto =  UserProgressServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'lesson_id' => $lesson->id,
            'is_completed' => false
        ]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $this->expectException(ValidationException::class);
        $service->update($dto, $userProgress->id, $this->noopAction());
    }

    #[Test]
    public function it_deletes_user_progress_and_returns_204()
    {
        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgressById')
            ->once()
            ->andReturn($userProgress);
        $userProgressRepository->shouldReceive('delete')->once();

        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $service->delete($userProgress->id);
    }

    #[Test]
    public function it_lists_user_progress_filtered_by_single_customer_id(): void
    {
        $customer = Customer::factory()->create();
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['customer_id' => $customer->id]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    #[Test]
    public function it_lists_user_progress_filtered_by_array_of_customer_ids(): void
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['customer_id' => [$customer1->id, $customer2->id]]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_customer_id_array_on_list(): void
    {
        $this->expectException(ValidationException::class);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('getUserProgresses');
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['customer_id' => ['not-an-integer', 'also-invalid']]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $service->list($dto);
    }

    #[Test]
    public function it_lists_user_progress_filtered_by_single_course_id(): void
    {
        $course = Course::factory()->create();
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['course_id' => $course->id]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    #[Test]
    public function it_lists_user_progress_filtered_by_array_of_course_ids(): void
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['course_id' => [$course1->id, $course2->id]]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_course_id_array_on_list(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The course id must be an integer or an array of integers.');

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('getUserProgresses');
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['course_id' => ['not-an-integer', 'also-invalid']]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $service->list($dto);
    }

    #[Test]
    public function it_lists_user_progress_filtered_by_single_node_id(): void
    {
        $node = Node::factory()->create();
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['node_id' => $node->id]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    #[Test]
    public function it_lists_user_progress_filtered_by_array_of_node_ids(): void
    {
        $node1 = Node::factory()->create();
        $node2 = Node::factory()->create();
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgresses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['node_id' => [$node1->id, $node2->id]]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_node_id_array_on_list(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The node id must be an integer or an array of integers.');

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldNotReceive('getUserProgresses');
        $this->app->instance(UserProgressRepositoryInterface::class, $userProgressRepository);

        $dto = UserProgressServiceDTO::fromArray(['node_id' => ['not-an-integer', 'also-invalid']]);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());
        $service->list($dto);
    }

    #[Test]
    public function it_sets_completed_at_when_marking_a_lesson_as_completed_for_the_first_time(): void
    {
        $userProgress = UserProgress::factory()->create([
            'is_completed' => false,
            'completed_at' => null,
        ]);

        $repository = app()->make(UserProgressRepository::class);
        $action = Mockery::mock(IsToCompleteCourseActionInterface::class)->shouldIgnoreMissing();

        $dto = UserProgressServiceDTO::fromArray([
            'is_completed' => true,
        ]);

        $service = new UserProgressService($repository, new UserProgressValidator());
        $result = $service->update($dto, $userProgress->id, $action);

        $this->assertTrue($result->is_completed);
        $this->assertNotNull($result->completed_at);
    }

    #[Test]
    public function it_keeps_completed_at_when_a_later_update_omits_is_completed(): void
    {
        $userProgress = UserProgress::factory()->create([
            'is_completed' => true,
            'completed_at' => now()->subDay(),
        ]);
        $originalCompletedAt = $userProgress->completed_at;

        $repository = app()->make(UserProgressRepository::class);
        $action = Mockery::mock(IsToCompleteCourseActionInterface::class)->shouldIgnoreMissing();

        // update parcial, sem reenviar 'is_completed' — não deveria desmarcar a conclusão já registrada.
        $dto = UserProgressServiceDTO::fromArray([
            'lesson_id' => $userProgress->lesson_id,
        ]);

        $service = new UserProgressService($repository, new UserProgressValidator());
        $result = $service->update($dto, $userProgress->id, $action);

        $this->assertTrue($result->is_completed);
        $this->assertNotNull($result->completed_at);
        $this->assertEquals($originalCompletedAt->format('Y-m-d H:i'), $result->completed_at->format('Y-m-d H:i'));
    }

    #[Test]
    public function it_returns_the_deleted_user_progress()
    {
        $userProgress = UserProgress::factory()->create();

        $userProgressRepository = Mockery::mock(UserProgressRepositoryInterface::class);
        $userProgressRepository->shouldReceive('getUserProgressById')
            ->once()
            ->with($userProgress->id)
            ->andReturn($userProgress);
        $userProgressRepository->shouldReceive('delete')->once()->with($userProgress);

        $service = new UserProgressService($userProgressRepository, new UserProgressValidator());

        $this->assertSame($userProgress, $service->delete($userProgress->id));
    }

    #[Test]
    public function it_soft_deletes_user_progress_keeping_the_row_in_the_database()
    {
        $userProgress = UserProgress::factory()->create();

        $service = new UserProgressService(app(UserProgressRepositoryInterface::class), new UserProgressValidator());
        $deleted = $service->delete($userProgress->id);

        $this->assertEquals($userProgress->id, $deleted->id);
        $this->assertSoftDeleted('user_progress', ['id' => $userProgress->id]);
    }

    private function createDto(array $overrides = []): UserProgressServiceDTO
    {
        return UserProgressServiceDTO::fromArray(array_merge([
            'user_id' => User::factory()->create()->id,
            'lesson_id' => Lesson::factory()->create()->id,
            'is_completed' => false,
        ], $overrides));
    }

    #[Test]
    public function it_creates_a_not_completed_progress_without_completed_at(): void
    {
        $service = new UserProgressService(app()->make(UserProgressRepository::class), new UserProgressValidator());

        $result = $service->create($this->createDto(['is_completed' => false, 'progress_time' => 42]), $this->noopAction());

        $this->assertFalse($result->is_completed);
        $this->assertNull($result->completed_at);
        $this->assertSame(42, $result->progress_time);
        $this->assertDatabaseHas('user_progress', ['id' => $result->id, 'is_completed' => 0]);
    }

    #[Test]
    public function it_sets_completed_at_on_the_server_when_creating_a_completed_progress(): void
    {
        $service = new UserProgressService(app()->make(UserProgressRepository::class), new UserProgressValidator());

        $result = $service->create($this->createDto(['is_completed' => true]), $this->noopAction());

        $this->assertTrue($result->is_completed);
        $this->assertNotNull($result->completed_at);
    }

    #[Test]
    public function it_accepts_an_integer_progress_time_on_create_and_update(): void
    {
        $repository = app()->make(UserProgressRepository::class);
        $service = new UserProgressService($repository, new UserProgressValidator());
        $action = Mockery::mock(IsToCompleteCourseActionInterface::class)->shouldIgnoreMissing();

        $created = $service->create($this->createDto(['progress_time' => 120]), $this->noopAction());
        $updated = $service->update(UserProgressServiceDTO::fromArray(['progress_time' => 300]), $created->id, $action);

        $this->assertSame(120, $created->progress_time);
        $this->assertSame(300, $updated->progress_time);
    }

    #[Test]
    public function it_treats_a_missing_is_completed_as_false_on_create(): void
    {
        $repository = Mockery::mock(UserProgressRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto->is_completed === false && $dto->completed_at === null))
            ->andReturn(UserProgress::factory()->make(['is_completed' => false]));

        $service = new UserProgressService($repository, new UserProgressValidator());

        $service->create(UserProgressServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'lesson_id' => Lesson::factory()->create()->id,
        ]), $this->noopAction());
    }

    private function noopAction(): IsToCompleteCourseActionInterface
    {
        return Mockery::mock(IsToCompleteCourseActionInterface::class)->shouldIgnoreMissing(false);
    }

    #[Test]
    public function it_dispatches_user_course_completed_event_on_create_when_action_says_course_is_complete(): void
    {
        Event::fake([UserCourseCompletedEvent::class]);
        $service = new UserProgressService(app()->make(UserProgressRepository::class), new UserProgressValidator());

        $action = Mockery::mock(IsToCompleteCourseActionInterface::class);
        $action->shouldReceive('courseCompleteInUserProgress')->once()->andReturn(true);

        $result = $service->create($this->createDto(['is_completed' => true]), $action);

        Event::assertDispatched(UserCourseCompletedEvent::class, function (UserCourseCompletedEvent $event) use ($result) {
            return $event->userId === $result->user_id
                && $event->course_id === $result->lesson->node->course_id;
        });
    }

    #[Test]
    public function it_does_not_dispatch_user_course_completed_event_on_create_when_course_is_not_complete(): void
    {
        Event::fake([UserCourseCompletedEvent::class]);
        $service = new UserProgressService(app()->make(UserProgressRepository::class), new UserProgressValidator());

        $action = Mockery::mock(IsToCompleteCourseActionInterface::class);
        $action->shouldReceive('courseCompleteInUserProgress')->once()->andReturn(false);

        $service->create($this->createDto(['is_completed' => true]), $action);

        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }

    #[Test]
    public function it_does_not_check_course_completion_on_create_when_the_lesson_is_not_completed(): void
    {
        Event::fake([UserCourseCompletedEvent::class]);
        $service = new UserProgressService(app()->make(UserProgressRepository::class), new UserProgressValidator());

        $action = Mockery::mock(IsToCompleteCourseActionInterface::class);
        $action->shouldNotReceive('courseCompleteInUserProgress');

        $service->create($this->createDto(['is_completed' => false]), $action);

        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }
}
