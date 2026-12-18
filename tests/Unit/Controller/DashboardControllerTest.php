<?php

namespace Controller;

use App\DTO\Response\Dashboard\DashboardStatsDTO;
use App\DTO\Response\Dashboard\EnrollmentByMonthDTO;
use App\DTO\Response\Dashboard\MostCompletedCourseDTO;
use App\DTO\Response\Dashboard\UserActivityByMonthDTO;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Tenant;
use App\Services\Contracts\DashboardServiceInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_stats()
    {
        $user = $this->authenticatedUser();

        $statsDTO = DashboardStatsDTO::fromQuery((object)[
            'total_users' => 100,
            'total_students' => 80,
            'total_trainers' => 15,
            'total_managers' => 5,
            'total_courses' => 50,
            'total_nodes' => 200,
            'total_lessons' => 500,
            'average_lessons_per_course' => 10.0,
            'total_enrollments' => 300,
            'completion_rate' => 75.5,
            'total_tenants' => 10,
            'total_exams' => 25,
            'total_exam_attempts' => 150,
            'exam_pass_rate' => 80.0
        ]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getStats')
            ->once()
            ->andReturn($statsDTO);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/stats', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'total_users',
                'total_students',
                'total_trainers',
                'total_managers',
                'total_courses',
                'total_nodes',
                'total_lessons',
                'average_lessons_per_course',
                'total_enrollments',
                'completion_rate',
                'total_tenants',
                'total_exams',
                'total_exam_attempts',
                'exam_pass_rate',
            ]
        ]);
    }

    #[Test]
    public function it_returns_correct_data_types_for_stats()
    {
        $user = $this->authenticatedUser();

        $statsDTO = DashboardStatsDTO::fromQuery((object)[
            'total_users' => 100,
            'total_students' => 80,
            'total_trainers' => 15,
            'total_managers' => 5,
            'total_courses' => 50,
            'total_nodes' => 200,
            'total_lessons' => 500,
            'average_lessons_per_course' => 10.0,
            'total_enrollments' => 300,
            'completion_rate' => 75.5,
            'total_tenants' => 10,
            'total_exams' => 25,
            'total_exam_attempts' => 150,
            'exam_pass_rate' => 80.0
        ]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getStats')
            ->once()
            ->andReturn($statsDTO);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/stats', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['total_users']);
        $this->assertIsInt($json['total_students']);
        $this->assertIsInt($json['total_trainers']);
        $this->assertIsInt($json['total_managers']);
        $this->assertIsInt($json['total_courses']);
        $this->assertIsInt($json['total_nodes']);
        $this->assertIsInt($json['total_lessons']);
        $this->assertIsNumeric($json['average_lessons_per_course']);
        $this->assertIsInt($json['total_enrollments']);
        $this->assertIsNumeric($json['completion_rate']);
        $this->assertIsInt($json['total_tenants']);
        $this->assertIsInt($json['total_exams']);
        $this->assertIsInt($json['total_exam_attempts']);
        $this->assertIsNumeric($json['exam_pass_rate']);
    }

    #[Test]
    public function it_returns_correct_json_structure_for_enrollments_by_month()
    {
        $user = $this->authenticatedUser();

        $enrollments = collect([
            EnrollmentByMonthDTO::fromQuery((object)['year' => 2024, 'month' => 1, 'total' => 100]),
            EnrollmentByMonthDTO::fromQuery((object)['year' => 2024, 'month' => 2, 'total' => 150]),
        ]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getEnrollmentsByRange')
            ->once()
            ->andReturn($enrollments);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/enrollments-by-month', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'month',
                    'total',
                ]
            ]
        ]);
    }

    #[Test]
    public function it_returns_correct_data_types_for_enrollments_by_month()
    {
        $user = $this->authenticatedUser();

        $enrollments = collect([
            EnrollmentByMonthDTO::fromQuery((object)['year' => 2024, 'month' => 1, 'total' => 100]),
        ]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getEnrollmentsByRange')
            ->once()
            ->andReturn($enrollments);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/enrollments-by-month', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsString($json[0]['month']);
        $this->assertIsInt($json[0]['total']);
    }

    #[Test]
    public function it_returns_correct_json_structure_for_most_completed_courses()
    {
        $user = $this->authenticatedUser();

        $courses = collect([
            MostCompletedCourseDTO::fromQuery((object)['id' => 1, 'name' => 'Course 1', 'completions' => 50]),
            MostCompletedCourseDTO::fromQuery((object)['id' => 2, 'name' => 'Course 2', 'completions' => 40]),
        ]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getMostCompletedCourses')
            ->once()
            ->andReturn($courses);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/most-completed-courses', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'completions',
                ]
            ]
        ]);
    }

    #[Test]
    public function it_returns_correct_data_types_for_most_completed_courses()
    {
        $user = $this->authenticatedUser();

        $courses = collect([
            MostCompletedCourseDTO::fromQuery((object)['id' => 1, 'name' => 'Course 1', 'completions' => 50]),
        ]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getMostCompletedCourses')
            ->once()
            ->andReturn($courses);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/most-completed-courses', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json[0]['id']);
        $this->assertIsString($json[0]['name']);
        $this->assertIsInt($json[0]['completions']);
    }

    #[Test]
    public function it_returns_correct_json_structure_for_user_activity_by_month()
    {
        $user = $this->authenticatedUser();

        $activity = collect([
            UserActivityByMonthDTO::fromQuery((object)['month' => '2024-01', 'active_users' => 100]),
            UserActivityByMonthDTO::fromQuery((object)['month' => '2024-02', 'active_users' => 120]),
        ]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getUserActivityByRange')
            ->once()
            ->andReturn($activity);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/user-activity-by-month', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'month',
                    'active_users',
                ]
            ]
        ]);
    }

    #[Test]
    public function it_returns_correct_data_types_for_user_activity_by_month()
    {
        $user = $this->authenticatedUser();

        $activity = collect([
            UserActivityByMonthDTO::fromQuery((object)['month' => '2024-01', 'active_users' => 100]),
        ]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getUserActivityByRange')
            ->once()
            ->andReturn($activity);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/user-activity-by-month', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsString($json[0]['month']);
        $this->assertIsInt($json[0]['active_users']);
    }

    #[Test]
    public function it_forwards_time_range_query_param_to_the_service()
    {
        $user = $this->authenticatedUser();

        $enrollments = collect([]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getEnrollmentsByRange')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto->time_range === 'week'))
            ->andReturn($enrollments);

        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/enrollments-by-month?time_range=week', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_rejects_invalid_time_range_query_param()
    {
        $user = $this->authenticatedUser();

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldNotReceive('getEnrollmentsByRange');
        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/enrollments-by-month?time_range=year', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/dashboard/stats', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/dashboard/enrollments-by-month', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/dashboard/most-completed-courses', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/dashboard/user-activity-by-month', [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    public static function allowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'trainer'   => [RoleNames::TRAINER->value],
            'director'  => [RoleNames::DIRECTOR->value],
            'manager'   => [RoleNames::MANAGER->value],
        ];
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_stats_access_for_allowed_roles(string $role)
    {
        $user = $this->authenticatedUser($role);

        $statsDTO = DashboardStatsDTO::fromQuery((object)[]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getStats')->once()->andReturn($statsDTO);
        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/stats', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_denies_stats_access_for_student()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldNotReceive('getStats');
        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($user)->getJson('/api/dashboard/stats', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_injects_tenant_id_for_director_on_stats()
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $statsDTO = DashboardStatsDTO::fromQuery((object)[]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getStats')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto->tenant_id === $tenant->id && $dto->customer_id === null))
            ->andReturn($statsDTO);
        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        // Director não precisa enviar tenant_id — prepareForValidation injeta Auth::user()->tenant_id
        $response = $this->actingAs($director)->getJson('/api/dashboard/stats', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_injects_customer_id_for_manager_on_stats()
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $statsDTO = DashboardStatsDTO::fromQuery((object)[]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getStats')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto->customer_id === $customer->id && $dto->tenant_id === null))
            ->andReturn($statsDTO);
        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        $response = $this->actingAs($manager)->getJson('/api/dashboard/stats', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_injects_own_courses_for_trainer_on_stats()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $ownCourse = Course::factory()->create(['instructor_id' => $trainer->id]);
        Course::factory()->create();

        $statsDTO = DashboardStatsDTO::fromQuery((object)[]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getStats')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto->course_id === [$ownCourse->id]))
            ->andReturn($statsDTO);
        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        // Trainer não precisa (nem consegue) enviar course_id — prepareForValidation
        // injeta os cursos onde ele é instructor_id, ignorando qualquer valor enviado.
        $response = $this->actingAs($trainer)->getJson('/api/dashboard/stats?course_id=999', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_injects_no_match_sentinel_for_trainer_without_courses_on_stats()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        // Nenhum curso com instructor_id = $trainer->id.
        Course::factory()->create();

        $statsDTO = DashboardStatsDTO::fromQuery((object)[]);

        $dashboardService = Mockery::mock(DashboardServiceInterface::class);
        $dashboardService->shouldReceive('getStats')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto->course_id === [0]))
            ->andReturn($statsDTO);
        $this->app->instance(DashboardServiceInterface::class, $dashboardService);

        // Sem curso próprio, course_id deve virar [0] (sentinel "nenhum resultado"),
        // nunca [] — que faria os when($dto->course_id, ...) do Repository ignorarem
        // o filtro por inteiro e devolverem estatísticas globais pro Trainer.
        $response = $this->actingAs($trainer)->getJson('/api/dashboard/stats', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }
}
