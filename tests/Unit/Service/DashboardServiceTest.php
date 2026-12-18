<?php

namespace Service;

use App\DTO\Repository\DashboardRepositoryDTO;
use App\DTO\Response\Dashboard\DashboardStatsDTO;
use App\DTO\Response\Dashboard\EnrollmentByMonthDTO;
use App\DTO\Response\Dashboard\MostCompletedCourseDTO;
use App\DTO\Response\Dashboard\UserActivityByMonthDTO;
use App\DTO\Service\DashboardServiceDTO;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use App\Services\Implementation\DashboardService;
use App\Validators\DashboardValidator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    private function makeService(DashboardRepositoryInterface $repository): DashboardService
    {
        return new DashboardService($repository, new DashboardValidator());
    }

    #[Test]
    public function it_returns_stats_from_repository()
    {
        $statsDTO = DashboardStatsDTO::fromQuery((object)[
            'total_users' => 100,
            'total_students' => 80,
            'total_trainers' => 15,
            'total_managers' => 5,
            'total_courses' => 50,
        ]);

        $dashboardRepository = Mockery::mock(DashboardRepositoryInterface::class);
        $dashboardRepository->shouldReceive('getStats')
            ->once()
            ->with(Mockery::type(DashboardRepositoryDTO::class))
            ->andReturn($statsDTO);

        $service = $this->makeService($dashboardRepository);
        $result = $service->getStats(DashboardServiceDTO::fromArray([]));

        $this->assertInstanceOf(DashboardStatsDTO::class, $result);
        $this->assertEquals(100, $result->total_users);
        $this->assertEquals(80, $result->total_students);
        $this->assertEquals(15, $result->total_trainers);
        $this->assertEquals(5, $result->total_managers);
        $this->assertEquals(50, $result->total_courses);
    }

    #[Test]
    public function it_forwards_scope_filters_from_service_dto_to_repository_dto()
    {
        $statsDTO = DashboardStatsDTO::fromQuery((object)[]);

        $dashboardRepository = Mockery::mock(DashboardRepositoryInterface::class);
        $dashboardRepository->shouldReceive('getStats')
            ->once()
            ->with(Mockery::on(function (DashboardRepositoryDTO $dto) {
                return $dto->tenant_id === 1
                    && $dto->customer_id === null
                    && $dto->course_id === [2, 3];
            }))
            ->andReturn($statsDTO);

        $service = $this->makeService($dashboardRepository);
        $service->getStats(DashboardServiceDTO::fromArray([
            'tenant_id' => 1,
            'course_id' => [2, 3],
        ]));
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_filters_before_calling_repository()
    {
        $dashboardRepository = Mockery::mock(DashboardRepositoryInterface::class);
        $dashboardRepository->shouldNotReceive('getStats');

        $service = $this->makeService($dashboardRepository);

        $this->expectException(ValidationException::class);
        $service->getStats(DashboardServiceDTO::fromArray(['tenant_id' => ['not-an-id']]));
    }

    #[Test]
    public function it_returns_enrollments_by_range_from_repository()
    {
        $enrollments = collect([
            EnrollmentByMonthDTO::fromQuery((object)['year' => 2024, 'month' => 1, 'total' => 100]),
            EnrollmentByMonthDTO::fromQuery((object)['year' => 2024, 'month' => 2, 'total' => 150]),
        ]);

        $dashboardRepository = Mockery::mock(DashboardRepositoryInterface::class);
        $dashboardRepository->shouldReceive('getEnrollmentsByRange')
            ->once()
            ->with(Mockery::type(DashboardRepositoryDTO::class))
            ->andReturn($enrollments);

        $service = $this->makeService($dashboardRepository);
        $result = $service->getEnrollmentsByRange(DashboardServiceDTO::fromArray([]));

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(2, $result);
        $this->assertEquals('2024-01', $result[0]->month);
        $this->assertEquals(100, $result[0]->total);
    }

    #[Test]
    public function it_returns_most_completed_courses_from_repository()
    {
        $courses = collect([
            MostCompletedCourseDTO::fromQuery((object)['id' => 1, 'name' => 'Course 1', 'completions' => 50]),
        ]);

        $dashboardRepository = Mockery::mock(DashboardRepositoryInterface::class);
        $dashboardRepository->shouldReceive('getMostCompletedCourses')
            ->once()
            ->with(Mockery::type(DashboardRepositoryDTO::class))
            ->andReturn($courses);

        $service = $this->makeService($dashboardRepository);
        $result = $service->getMostCompletedCourses(DashboardServiceDTO::fromArray([]));

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
        $this->assertEquals(1, $result[0]->id);
        $this->assertEquals('Course 1', $result[0]->name);
        $this->assertEquals(50, $result[0]->completions);
    }

    #[Test]
    public function it_returns_user_activity_by_range_from_repository()
    {
        $activity = collect([
            UserActivityByMonthDTO::fromQuery((object)['month' => '2024-01', 'active_users' => 100]),
        ]);

        $dashboardRepository = Mockery::mock(DashboardRepositoryInterface::class);
        $dashboardRepository->shouldReceive('getUserActivityByRange')
            ->once()
            ->with(Mockery::type(DashboardRepositoryDTO::class))
            ->andReturn($activity);

        $service = $this->makeService($dashboardRepository);
        $result = $service->getUserActivityByRange(DashboardServiceDTO::fromArray([]));

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(1, $result);
        $this->assertEquals('2024-01', $result[0]->month);
        $this->assertEquals(100, $result[0]->active_users);
    }
}
