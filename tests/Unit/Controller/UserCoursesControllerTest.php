<?php

namespace Controller;

use App\DTO\Response\User\UserCoursesResponseDTO;
use App\DTO\Response\User\UserCoursesTrainingsResponseDTO;
use App\Models\Course;
use App\Models\Training;
use App\Models\User;
use App\Services\Contracts\User\UserCourseServiceInterface;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCoursesControllerTest extends TestCase
{
    #[Test]
    public function it_returns_training_based_on_courses_acquired_by_user_id(){
        $user = $this->authenticatedUser();
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        $course1 = Course::factory()->create(['training_id' => $training1->id]);
        $course2 = Course::factory()->create(['training_id' => $training2->id]);
        $course3 = Course::factory()->create(['training_id' => $training2->id]);
        $mockUser = User::factory()->create();
        $mockUser->courses()->attach([
            $course1->id,
            $course2->id,
            $course3->id
        ]);

        $rows = collect([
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
                'course_price' => $course2->price,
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

        $paginated = new LengthAwarePaginator($rows, 10, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCoursesTrainings')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/{$mockUser->id}/trainings", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'user_id',
                    'training_id',
                    'training_name',
                    'courses' => [
                        '*' => [
                            'course_id',
                            'course_name',
                            'course_price',
                        ]
                    ]
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertCount(2,$json);
        foreach ($json as $k => $item) {
            $this->assertEquals($item['user_id'], $paginated->items()[$k]->user_id);
            $this->assertEquals($item['training_id'], $paginated->items()[$k]->training_id);
            $this->assertEquals($item['training_name'], $paginated->items()[$k]->training_name);
            foreach ($item['courses'] as $j => $course) {
                $this->assertEquals($course['course_id'], $paginated->items()[$k]->courses[$j]->course_id);
                $this->assertEquals($course['course_name'], $paginated->items()[$k]->courses[$j]->course_name);
                $this->assertEquals($course['course_price'], $paginated->items()[$k]->courses[$j]->course_price);
            }
        }
    }

    #[Test]
    public function it_returns_user_courses_with_correct_structure()
    {
        $user = $this->authenticatedUser();

        $mockUser = User::factory()->create();
        $course1 = Course::factory()->create(['name' => 'PHP Course', 'price' => 100.00]);
        $course2 = Course::factory()->create(['name' => 'Laravel Course', 'price' => 200.00]);

        $mockUser->courses()->attach([
            $course1->id => ['completed_at' => now()],
            $course2->id => ['completed_at' => null],
        ]);

        $rows = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price,
                'completed_at' => now()->toDateTimeString(),
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ]),
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course2->id,
                'course_name' => $course2->name,
                'course_price' => $course2->price,
                'completed_at' => Carbon::now()->format('Y-m-d'),
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ])
        ]);

        $paginated = new LengthAwarePaginator($rows, 2, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/{$mockUser->id}/courses", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'user_id',
                    'course_id',
                    'course_name',
                    'completed_at',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertCount(2, $json);

        foreach ($json as $item) {
            $this->assertIsInt($item['user_id']);
            $this->assertIsInt($item['course_id']);
            $this->assertIsString($item['course_name']);
            $this->assertIsString($item['completed_at']);
            $this->assertIsString($item['created_at']);
            $this->assertIsString($item['updated_at']);
        }
    }

    #[Test]
    public function it_filters_user_courses_by_course_id()
    {
        $user = $this->authenticatedUser();

        $mockUser = User::factory()->create();
        $course1 = Course::factory()->create();

        $mockUser->courses()->attach($course1->id, [
            'completed_at' => now(),
        ]);

        $rows = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price,
                'completed_at' => now()->toDateTimeString(),
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ])
        ]);

        $paginated = new LengthAwarePaginator($rows, 1, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?course_id={$course1->id}",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($course1->id, $json[0]['course_id']);
    }

    #[Test]
    public function it_filters_user_courses_by_is_completed_true()
    {
        $user = $this->authenticatedUser();

        $mockUser = User::factory()->create();
        $course1 = Course::factory()->create();

        $mockUser->courses()->attach($course1->id, [
            'completed_at' => now(),
        ]);

        $rows = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price,
                'completed_at' => now()->toDateTimeString(),
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ])
        ]);

        $paginated = new LengthAwarePaginator($rows, 1, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?is_completed=1",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertIsString($json[0]['completed_at']);
    }

    #[Test]
    public function it_filters_user_courses_by_is_completed_false()
    {
        $user = $this->authenticatedUser();

        $mockUser = User::factory()->create();
        $course1 = Course::factory()->create();

        $mockUser->courses()->attach($course1->id, [
            'completed_at' => null,
        ]);

        $rows = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price,
                'completed_at' => null,
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ])
        ]);

        $paginated = new LengthAwarePaginator($rows, 1, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?is_completed=0",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertNull($json[0]['completed_at']);
    }

    #[Test]
    public function it_returns_user_courses_with_custom_pagination()
    {
        $user = $this->authenticatedUser();

        $mockUser = User::factory()->create();
        $courses = Course::factory()->count(15)->create();

        $rows = collect();
        foreach ($courses->take(5) as $course) {
            $rows->push(UserCoursesResponseDTO::fromQuery((object)[
                'user_id' => $mockUser->id,
                'course_id' => $course->id,
                'course_name' => $course->name,
                'course_price' => $course->price,
                'completed_at' => null,
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ]));
        }

        $paginated = new LengthAwarePaginator($rows, 15, 5, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?perPage=5",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(5, $json);
    }

    #[Test]
    public function it_returns_empty_array_when_user_has_no_courses()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $paginated = new LengthAwarePaginator(collect([]), 0, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(0, $json);
    }

    #[Test]
    public function it_validates_course_id_must_be_integer_in_get_user_courses()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldNotReceive('getUserCourses');

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?course_id=invalid",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_completed_at_must_be_date_in_get_user_courses()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldNotReceive('getUserCourses');

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?completed_at[]=invalid",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_per_page_must_be_integer_in_get_user_courses()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldNotReceive('getUserCourses');

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?perPage=invalid",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_filters_user_courses_with_combined_filters()
    {
        $user = $this->authenticatedUser();

        $mockUser = User::factory()->create();
        $course1 = Course::factory()->create();

        $mockUser->courses()->attach($course1->id, [
            'completed_at' => now(),
        ]);

        $rows = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'id' => 1,
                'user_id' => $mockUser->id,
                'course_id' => $course1->id,
                'course_name' => $course1->name,
                'course_price' => $course1->price,
                'completed_at' => now()->toDateTimeString(),
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ])
        ]);

        $paginated = new LengthAwarePaginator($rows, 1, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?course_id={$course1->id}&is_completed=1",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($course1->id, $json[0]['course_id']);
        $this->assertIsString($json[0]['completed_at']);
    }

    #[Test]
    public function it_accepts_nullable_course_id_in_user_courses_request()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $paginated = new LengthAwarePaginator(collect([]), 0, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?course_id=",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_accepts_nullable_completed_at_in_user_courses_request()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $paginated = new LengthAwarePaginator(collect([]), 0, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?completed_at=",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_accepts_completed_at_date_range()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $paginated = new LengthAwarePaginator(collect([]), 0, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);
        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?completed_at[]=2026-01-01&completed_at[]=2026-12-31",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );
        $response->assertSuccessful();
    }

    #[Test]
    public function it_validates_per_page_accepts_positive_integers()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $paginated = new LengthAwarePaginator(collect([]), 0, 50, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?perPage=50",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_rejects_float_values_for_course_id()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldNotReceive('getUserCourses');

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?course_id=1.5",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_rejects_float_values_for_per_page()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldNotReceive('getUserCourses');

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?perPage=10.5",
            [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_filters_user_courses_by_vendor_id()
    {
        $user     = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $vendor   = User::factory()->create();
        $course   = Course::factory()->create();

        $mockUser->courses()->attach($course->id, [
            'completed_at' => null,
            'vendor_id'    => $vendor->id,
        ]);

        $rows = collect([
            UserCoursesResponseDTO::fromQuery((object)[
                'user_id'      => $mockUser->id,
                'course_id'    => $course->id,
                'vendor_id'    => $vendor->id,
                'course_name'  => $course->name,
                'course_price' => $course->price,
                'completed_at' => null,
                'created_at'   => now()->toDateTimeString(),
                'updated_at'   => now()->toDateTimeString(),
            ])
        ]);

        $paginated = new LengthAwarePaginator($rows, 1, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?vendor_id={$vendor->id}",
            [
                'Accept'        => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($vendor->id, $json[0]['vendor_id']);
    }

    #[Test]
    public function it_validates_vendor_id_must_be_integer_in_get_user_courses()
    {
        $user     = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldNotReceive('getUserCourses');

        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/{$mockUser->id}/courses?vendor_id=invalid",
            [
                'Accept'        => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_returns_the_exam_of_each_user_course_or_null()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $withExam = Course::factory()->create();
        $withoutExam = Course::factory()->create();

        $row = fn (Course $course, array $exam = []) => UserCoursesResponseDTO::fromQuery((object) array_merge([
            'user_id' => $mockUser->id,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'course_price' => $course->price,
            'completed_at' => null,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ], $exam));

        $paginated = new LengthAwarePaginator(collect([
            $row($withExam, ['exam_id' => 7, 'exam_name' => 'Final Exam', 'exam_is_active' => 0]),
            $row($withoutExam),
        ]), 2, 10, 1);

        $userService = Mockery::mock(UserCourseServiceInterface::class);
        $userService->shouldReceive('getUserCourses')->once()->andReturn($paginated);
        $this->app->instance(UserCourseServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/{$mockUser->id}/courses", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $data = $response->json('data');
        $this->assertSame(['id' => 7, 'name' => 'Final Exam', 'is_active' => false], $data[0]['exam']);
        $this->assertArrayHasKey('exam', $data[1]);
        $this->assertNull($data[1]['exam']);
    }
}
