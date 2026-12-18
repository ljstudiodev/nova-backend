<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\DashboardServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\DashboardRequest;
use App\Http\Resources\DashboardStatsResource;
use App\Http\Resources\EnrollmentsByMonthResource;
use App\Http\Resources\MostCompletedCoursesResource;
use App\Http\Resources\UserActivityByMonthResource;
use App\Services\Contracts\DashboardServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DashboardController extends Controller
{
    private DashboardServiceInterface $dashboardService;

    public function __construct(DashboardServiceInterface $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * @OA\Get(
     *      path="/api/dashboard/stats",
     *      tags={"Dashboard"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get Dashboard Stats",
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="total_users", type="integer", example=150),
     *          @OA\Property(property="total_courses", type="integer", example=30),
     *          @OA\Property(property="total_enrollments", type="integer", example=500),
     *          @OA\Property(property="total_revenue", type="number", example=15000.00)
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getStats(DashboardRequest $request): DashboardStatsResource
    {
        $this->validateHeaders($request);

        $stats = $this->dashboardService->getStats(DashboardServiceDTO::fromArray($request->validated()));

        return new DashboardStatsResource($stats);
    }

    /**
     * @OA\Get(
     *      path="/api/dashboard/enrollments-by-month",
     *      tags={"Dashboard"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get Enrollments by Month",
     *      @OA\Parameter(
     *          name="granularity",
     *          in="query",
     *          required=false,
     *          description="Size of each point: day (last 30 days, one point per day), week (last 12 weeks, one point per week labelled by its Monday) or month (last 6 months). Without it, the last 6 months grouped by month (or the time_range window).",
     *          @OA\Schema(type="string", enum={"day","week","month"})
     *      ),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="month", type="string", example="2024-01"),
     *          @OA\Property(property="total", type="integer", example=42)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getEnrollmentsByMonth(DashboardRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);

        $enrollments = $this->dashboardService->getEnrollmentsByRange(DashboardServiceDTO::fromArray($request->validated()));

        return EnrollmentsByMonthResource::collection($enrollments);
    }

    /**
     * @OA\Get(
     *      path="/api/dashboard/most-completed-courses",
     *      tags={"Dashboard"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get Most Completed Courses",
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="course_id", type="integer", example=1),
     *          @OA\Property(property="course_name", type="string", example="Sales 101"),
     *          @OA\Property(property="completions", type="integer", example=87)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getMostCompletedCourses(DashboardRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);

        $courses = $this->dashboardService->getMostCompletedCourses(DashboardServiceDTO::fromArray($request->validated()));

        return MostCompletedCoursesResource::collection($courses);
    }

    /**
     * @OA\Get(
     *      path="/api/dashboard/user-activity-by-month",
     *      tags={"Dashboard"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get User Activity by Month",
     *      @OA\Parameter(
     *          name="granularity",
     *          in="query",
     *          required=false,
     *          description="Size of each point: day (last 30 days, one point per day), week (last 12 weeks, one point per week labelled by its Monday) or month (last 6 months). Without it, the last 6 months grouped by month (or the time_range window).",
     *          @OA\Schema(type="string", enum={"day","week","month"})
     *      ),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="month", type="string", example="2024-01"),
     *          @OA\Property(property="active_users", type="integer", example=120)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getUserActivityByMonth(DashboardRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);

        $activity = $this->dashboardService->getUserActivityByRange(DashboardServiceDTO::fromArray($request->validated()));

        return UserActivityByMonthResource::collection($activity);
    }
}
