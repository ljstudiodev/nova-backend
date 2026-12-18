<?php

namespace Service;

use App\DTO\Response\User\UserCoursesResponseDTO;
use App\DTO\Response\User\UserCoursesTrainingsResponseDTO;
use App\DTO\Service\User\UserCoursesServiceDTO;
use App\Models\Course;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Contracts\User\UserCoursesRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Implementation\User\UserCourseService;
use App\Validators\User\UserCourseValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCourseServiceTest extends TestCase
{
    #[Test]
    public function it_returns_training_based_on_courses_acquired_by_user_id(){
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        $course3 = Course::factory()->create(['training_id' => $training2->id]);
        $mockUser = User::factory()->create();
        $mockUser->courses()->sync([
            $course1->id,
            $course2->id,
            $course3->id
        ]);

        $collection = collect([
            UserCoursesTrainingsResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'training_id' => $training1->id,
                'training_name' => $training1->name,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price
            ]),
            UserCoursesTrainingsResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'training_id' => $training2->id,
                'training_name' => $training2->name,
                'course_id' => $course2->id,
                'course_name' => $course2->name,
                'course_price' => $course2->price
            ]),
            UserCoursesTrainingsResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'training_id' => $training2->id,
                'training_name' => $training2->name,
                'course_id' => $course3->id,
                'course_name' => $course3->name,
                'course_price' => $course3->price,
            ])
        ]);

        $paginated = new LengthAwarePaginator($collection, 10, 10, 1);


        $userCoursesRepository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $userCoursesRepository->shouldReceive('getUserCoursesTrainings')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserCoursesRepositoryInterface::class, $userCoursesRepository);

        $dto = UserCoursesServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $userService = new UserCourseService($userCoursesRepository, new UserCourseValidator());
        $response = $userService->getUserCoursesTrainings($dto, $mockUser->id);

        $this->assertCount(3, $response->items());

        foreach ($response->items() as $k => $item){
            $this->assertEquals($collection[$k]->user_id, $item->user_id);
            $this->assertEquals($collection[$k]->training_id, $item->training_id);
            $this->assertEquals($collection[$k]->training_name, $item->training_name);
            $this->assertEquals($collection[$k]->course_id, $item->course_id);
            $this->assertEquals($collection[$k]->course_name, $item->course_name);
            $this->assertEquals($collection[$k]->course_price, $item->course_price);
        }
    }

    #[Test]
    public function it_returns_for_non_existent_user_on_training_based_on_most_courses_acquired_by_user_id(){
        $randomInt = random_int(3,10);
        User::factory()->create(['id' => 2]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $userCoursesRepository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $userCoursesRepository->shouldNotReceive('getUserCoursesTrainings');
        $this->app->instance(UserCoursesRepositoryInterface::class, $userCoursesRepository);

        $dto = UserCoursesServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $userService = new UserCourseService($userCoursesRepository, new UserCourseValidator());
        $this->expectException(ValidationException::class);
        $userService->getUserCoursesTrainings($dto, $randomInt);
    }

    #[Test]
    public function it_returns_user_course(){
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();
        $mockUser = User::factory()->create();
        $mockUser->courses()->sync([
            $course1->id => [
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ],
            $course2->id => [
                'completed_at' => null,
            ],
            $course3->id => [
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ]
        ]);

        $collection = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price,
                'completed_at' => $mockUser->courses->get(0)->pivot->completed_at,
                'created_at' => now()->format("Y-m-d H:i:s"),
                'updated_at' => now()->format("Y-m-d H:i:s")
            ]),
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course2->id,
                'course_name' => $course2->name,
                'course_price' => $course2->price,
                'completed_at' => $mockUser->courses->get(1)->pivot->completed_at,
                'created_at' => now()->format("Y-m-d H:i:s"),
                'updated_at' => now()->format("Y-m-d H:i:s")
            ]),
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course3->id,
                'course_name' => $course3->name,
                'course_price' => $course3->price,
                'completed_at' => $mockUser->courses->get(2)->pivot->completed_at,
                'created_at' => now()->format("Y-m-d H:i:s"),
                'updated_at' => now()->format("Y-m-d H:i:s")
            ])
        ]);

        $paginated = new LengthAwarePaginator($collection, 10, 8, 1);

        $userCoursesRepository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $userCoursesRepository->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserCoursesRepositoryInterface::class, $userCoursesRepository);

        $dto = UserCoursesServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $userService = new UserCourseService($userCoursesRepository, new UserCourseValidator());
        $response = $userService->getUserCourses($dto, $mockUser->id);

        $this->assertCount(3, $response->items());

        foreach ($response->items() as $k => $item){
            $this->assertEquals($collection[$k]->user_id, $item->user_id);
            $this->assertEquals($collection[$k]->course_id, $item->course_id);
            $this->assertEquals($collection[$k]->course_name, $item->course_name);
            $this->assertEquals($collection[$k]->course_price, $item->course_price);
            $this->assertEquals($collection[$k]->is_completed, $item->is_completed);
            $this->assertEquals($collection[$k]->created_at, $item->created_at);
            $this->assertEquals($collection[$k]->updated_at, $item->updated_at);
        }
    }

    #[Test]
    public function it_returns_for_non_existent_user_on_course_based_user_courses(){
        $randomInt = random_int(3,10);
        User::factory()->create(['id' => 2]);

        $userCoursesRepository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $userCoursesRepository->shouldNotReceive('getUserCourses');
        $this->app->instance(UserCoursesRepositoryInterface::class, $userCoursesRepository);

        $dto = UserCoursesServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $userService = new UserCourseService($userCoursesRepository, new UserCourseValidator());
        $this->expectException(ValidationException::class);
        $userService->getUserCourses($dto, $randomInt);
    }

    #[Test]
    public function it_returns_user_courses_by_one_course_id(){
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();
        $mockUser = User::factory()->create();
        $mockUser->courses()->sync([
            $course1->id => [
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ],
            $course2->id => [
                'completed_at' => null,
            ],
            $course3->id => [
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ]
        ]);

        $collection = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price,
                'completed_at' => $mockUser->courses->get(0)->pivot->completed_at,
                'created_at' => now()->format("Y-m-d H:i:s"),
                'updated_at' => now()->format("Y-m-d H:i:s")
            ])
        ]);

        $paginated = new LengthAwarePaginator($collection, 10, 8, 1);

        $userCoursesRepository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $userCoursesRepository->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserCoursesRepositoryInterface::class, $userCoursesRepository);

        $dto = UserCoursesServiceDTO::fromArray([
            'course_id' => $course1->id
        ]);

        $userService = new UserCourseService($userCoursesRepository, new UserCourseValidator());
        $response = $userService->getUserCourses($dto, $mockUser->id);

        $this->assertCount(1, $response->items());

        foreach ($response->items() as $k => $item){
            $this->assertEquals($collection[$k]->user_id, $item->user_id);
            $this->assertEquals($collection[$k]->course_id, $item->course_id);
            $this->assertEquals($collection[$k]->course_name, $item->course_name);
            $this->assertEquals($collection[$k]->course_price, $item->course_price);
            $this->assertEquals($collection[$k]->is_completed, $item->is_completed);
            $this->assertEquals($collection[$k]->created_at, $item->created_at);
            $this->assertEquals($collection[$k]->updated_at, $item->updated_at);
        }
    }

    #[Test]
    public function it_returns_user_courses_by_multiple_course_id(){
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();
        $mockUser = User::factory()->create();
        $mockUser->courses()->sync([
            $course1->id => [
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ],
            $course2->id => [
                'completed_at' => null,
            ],
            $course3->id => [
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ]
        ]);

        $collection = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price,
                'completed_at' => $mockUser->courses->get(0)->pivot->completed_at,
                'created_at' => now()->format("Y-m-d H:i:s"),
                'updated_at' => now()->format("Y-m-d H:i:s")
            ]),
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course2->id,
                'course_name' => $course2->name,
                'course_price' => $course2->price,
                'completed_at' => $mockUser->courses->get(1)->pivot->completed_at,
                'created_at' => now()->format("Y-m-d H:i:s"),
                'updated_at' => now()->format("Y-m-d H:i:s")
            ]),
        ]);

        $paginated = new LengthAwarePaginator($collection, 10, 8, 1);

        $userCoursesRepository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $userCoursesRepository->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserCoursesRepositoryInterface::class, $userCoursesRepository);

        $dto = UserCoursesServiceDTO::fromArray([
            'course_id' => [$course1->id,$course2->id]
        ]);

        $userService = new UserCourseService($userCoursesRepository, new UserCourseValidator());
        $response = $userService->getUserCourses($dto, $mockUser->id);

        $this->assertCount(2, $response->items());

        foreach ($response->items() as $k => $item){
            $this->assertEquals($collection[$k]->user_id, $item->user_id);
            $this->assertEquals($collection[$k]->course_id, $item->course_id);
            $this->assertEquals($collection[$k]->course_name, $item->course_name);
            $this->assertEquals($collection[$k]->course_price, $item->course_price);
            $this->assertEquals($collection[$k]->is_completed, $item->is_completed);
            $this->assertEquals($collection[$k]->created_at, $item->created_at);
            $this->assertEquals($collection[$k]->updated_at, $item->updated_at);
        }
    }

    #[Test]
    public function it_fails_get_user_courses_by_course_id(){
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $course3 = Course::factory()->create();
        $mockUser = User::factory()->create();
        $mockUser->courses()->sync([
            $course1->id => [
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ],
            $course2->id => [
                'completed_at' => null,
            ],
            $course3->id => [
                'completed_at' => now()->format('Y-m-d H:i:s'),
            ]
        ]);

        $userCoursesRepository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $userCoursesRepository->shouldNotReceive('getUserCourses');
        $this->app->instance(UserCoursesRepositoryInterface::class, $userCoursesRepository);

        $dto = UserCoursesServiceDTO::fromArray([
            'course_id' => [$course1->name, $course2->name]
        ]);

        $userService = new UserCourseService($userCoursesRepository, new UserCourseValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The course id must be an integer or an array of integers.');
        $userService->getUserCourses($dto, $mockUser->id);
    }

}
