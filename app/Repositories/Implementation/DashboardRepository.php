<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\DashboardRepositoryDTO;
use App\DTO\Response\Dashboard\DashboardStatsDTO;
use App\DTO\Response\Dashboard\EnrollmentByMonthDTO;
use App\DTO\Response\Dashboard\MostCompletedCourseDTO;
use App\DTO\Response\Dashboard\UserActivityByMonthDTO;
use App\Enums\RoleNames;
use App\Enums\TimeRange;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserCoursePivot;
use App\Models\UserProgress;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardRepository implements DashboardRepositoryInterface
{
    public function getStats(DashboardRepositoryDTO $dto): DashboardStatsDTO
    {
        $stats = new \stdClass();

        $stats->total_users = User::
            when($dto->tenant_id, function ($query) use ($dto) {
                if (is_array($dto->tenant_id)) {
                    $query->whereIn('tenant_id', $dto->tenant_id);
                } else {
                    $query->where('tenant_id', $dto->tenant_id);
                }
            })
            ->when($dto->course_id, function ($query) use ($dto) {
                $query->whereHas('courses', function ($query) use ($dto) {
                    if (is_array($dto->course_id)) {
                        $query->whereIn('courses.id', $dto->course_id);
                    } else {
                        $query->where('courses.id', $dto->course_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto) {
                $query->whereHas('customer', function ($query) use ($dto) {
                    if (is_array($dto->customer_id)) {
                        $query->whereIn('customers.id', $dto->customer_id);
                    } else {
                        $query->where('customers.id', $dto->customer_id);
                    }
                });
            })
            ->count();

        $stats->total_students = User::
            whereHas('roles', function ($query) {
                $query->where('name', RoleNames::STUDENT->value);
            })
            ->when($dto->tenant_id, function ($query) use ($dto){
                if (is_array($dto->tenant_id)){
                    $query->whereIn('tenant_id', $dto->tenant_id);
                } else {
                    $query->where('tenant_id', $dto->tenant_id);
                }
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                if (is_array($dto->customer_id)){
                    $query->whereIn('customer_id', $dto->customer_id);
                } else {
                    $query->where('customer_id', $dto->customer_id);
                }
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('courses', function ($subQuery) use ($dto){
                    if (is_array($dto->course_id)){
                        $subQuery->whereIn('courses.id', $dto->course_id);
                    } else {
                        $subQuery->where('courses.id', $dto->course_id);
                    }
                });
            })
            ->distinct()
            ->count('users.id');

        $stats->total_trainers = User::
            whereHas('roles', function ($query) {
                $query->where('name', RoleNames::TRAINER->value);
            })
            ->when($dto->tenant_id, function ($query) use ($dto){
                if (is_array($dto->tenant_id)){
                    $query->whereIn('tenant_id', $dto->tenant_id);
                } else {
                    $query->where('tenant_id', $dto->tenant_id);
                }
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                if (is_array($dto->customer_id)){
                    $query->whereIn('customer_id', $dto->customer_id);
                } else {
                    $query->where('customer_id', $dto->customer_id);
                }
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('courses', function ($subQuery) use ($dto){
                    if (is_array($dto->course_id)){
                        $subQuery->whereIn('courses.id', $dto->course_id);
                    } else {
                        $subQuery->where('courses.id', $dto->course_id);
                    }
                });
            })
            ->distinct()
            ->count('users.id');

        $stats->total_managers = User::
            whereHas('roles', function ($query) use ($dto){
                $query->when($dto->tenant_id, function ($query) use ($dto){
                    $query->where('name', RoleNames::DIRECTOR->value);
                });
                $query->when($dto->customer_id, function ($query) use ($dto){
                    $query->where('name', RoleNames::MANAGER->value);
                })
                ->when(!$dto->tenant_id && !$dto->customer_id, function ($query) use ($dto){
                    $query->whereIn('name', [
                        RoleNames::ADMIN->value,
                        RoleNames::DEVELOPER->value,
                        RoleNames::DIRECTOR->value,
                        RoleNames::MANAGER->value,
                    ]);
                });
            })
            ->when($dto->tenant_id, function ($query) use ($dto){
                if (is_array($dto->tenant_id)){
                    $query->whereIn('tenant_id', $dto->tenant_id);
                } else {
                    $query->where('tenant_id', $dto->tenant_id);
                }
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                if (is_array($dto->customer_id)){
                    $query->whereIn('customer_id', $dto->customer_id);
                } else {
                    $query->where('customer_id', $dto->customer_id);
                }
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('courses', function ($subQuery) use ($dto){
                    if (is_array($dto->course_id)){
                        $subQuery->whereIn('courses.id', $dto->course_id);
                    } else {
                        $subQuery->where('courses.id', $dto->course_id);
                    }
                });
            })
            ->distinct()
            ->count('users.id');

        $stats->total_courses = Course::
            when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('instructor', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('instructor', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                if (is_array($dto->course_id)){
                    $query->whereIn('id', $dto->course_id);
                } else {
                    $query->where('id', $dto->course_id);
                }
            })
            ->count();

        $stats->total_nodes = Node::
            when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('course.instructor', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('course.instructor', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('course', function ($subQuery) use ($dto){
                    if (is_array($dto->course_id)){
                        $subQuery->whereIn('id', $dto->course_id);
                    } else {
                        $subQuery->where('id', $dto->course_id);
                    }
                });
            })
            ->whereNull('deleted_at')
            ->count();

        $stats->total_lessons = Lesson::
            when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('node.course.instructor', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('node.course.instructor', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('node.course', function ($subQuery) use ($dto){
                    if (is_array($dto->course_id)){
                        $subQuery->whereIn('id', $dto->course_id);
                    } else {
                        $subQuery->where('id', $dto->course_id);
                    }
                });
            })
            ->whereNull('deleted_at')
            ->count();

        $stats->average_lessons_per_course = $stats->total_courses > 0
            ? round($stats->total_lessons / $stats->total_courses, 1)
            : 0;

        $stats->total_enrollments = UserCoursePivot::
            when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                if (is_array($dto->course_id)){
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->whereNull('deleted_at')
            ->count();

        $completedEnrollments = UserCoursePivot::
            when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                if (is_array($dto->course_id)){
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->whereNull('deleted_at')
            ->whereNotNull('completed_at')
            ->count();

        $stats->completion_rate = $stats->total_enrollments > 0
            ? round(($completedEnrollments / $stats->total_enrollments) * 100, 2)
            : 0;

        $stats->total_tenants = Tenant::whereNull('deleted_at')
            ->when($dto->tenant_id, function ($query) use ($dto){
                if(is_array($dto->tenant_id)){
                    $query->whereIn('id', $dto->tenant_id);
                } else {
                    $query->where('id', $dto->tenant_id);
                }
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('users', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('users.courses', function ($subQuery) use ($dto){
                    if (is_array($dto->course_id)){
                        $subQuery->whereIn('courses.id', $dto->course_id);
                    } else {
                        $subQuery->where('courses.id', $dto->course_id);
                    }
                });
            })
            ->count();

        $stats->total_exams = Exam::
            when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('createdBy', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('createdBy', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $courseIds = is_array($dto->course_id) ? $dto->course_id : [$dto->course_id];
                $query->whereHas('createdBy', function ($subQuery) use ($courseIds){
                    $subQuery->whereIn('id', Course::whereIn('id', $courseIds)->pluck('instructor_id'));
                });
            })
            ->whereNull('deleted_at')
            ->count();

        $stats->total_exam_attempts = ExamAttempt::
            when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    $subQuery->whereHas('courses', function ($subQ) use ($dto){
                        if (is_array($dto->course_id)){
                            $subQ->whereIn('courses.id', $dto->course_id);
                        } else {
                            $subQ->where('courses.id', $dto->course_id);
                        }
                    });
                });
            })
            ->count();

        $stats->exam_pass_rate = $stats->total_exam_attempts > 0
            ? round((
                ExamAttempt::
                    when($dto->tenant_id, function ($query) use ($dto){
                        $query->whereHas('user', function ($subQuery) use ($dto){
                            if (is_array($dto->tenant_id)){
                                $subQuery->whereIn('tenant_id', $dto->tenant_id);
                            } else {
                                $subQuery->where('tenant_id', $dto->tenant_id);
                            }
                        });
                    })
                    ->when($dto->customer_id, function ($query) use ($dto){
                        $query->whereHas('user', function ($subQuery) use ($dto){
                            if (is_array($dto->customer_id)){
                                $subQuery->whereIn('customer_id', $dto->customer_id);
                            } else {
                                $subQuery->where('customer_id', $dto->customer_id);
                            }
                        });
                    })
                    ->when($dto->course_id, function ($query) use ($dto){
                        $query->whereHas('user', function ($subQuery) use ($dto){
                            $subQuery->whereHas('courses', function ($subQ) use ($dto){
                                if (is_array($dto->course_id)){
                                    $subQ->whereIn('courses.id', $dto->course_id);
                                } else {
                                    $subQ->where('courses.id', $dto->course_id);
                                }
                            });
                        });
                    })
                    ->where('passed', 1)->count() / $stats->total_exam_attempts

                ) * 100, 2)
            : 0;

        return DashboardStatsDTO::fromQuery($stats);
    }

    public function getEnrollmentsByRange(DashboardRepositoryDTO $dto): Collection
    {
        $enrollments = UserCoursePivot::
            when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                if (is_array($dto->course_id)){
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->when($dto->granularity, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.created_at', $this->granularityWindow($dto->granularity));
            })
            ->when(!$dto->granularity && $dto->time_range === TimeRange::DAILY->value, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.created_at', [Carbon::now()->startOfDay(), Carbon::now()->endOfDay()]);
            })
            ->when(!$dto->granularity && $dto->time_range === TimeRange::WEEKLY->value, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            })
            ->when(!$dto->granularity && $dto->time_range === TimeRange::MONTHLY->value, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
            })
            ->when(!$dto->granularity && !$dto->time_range, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.created_at', [Carbon::now()->subMonths(6)->startOfMonth(), Carbon::now()->endOfMonth()]);
            })
            ->select('created_at')
            ->whereNull('deleted_at')
            ->get();

        if ($dto->granularity) {
            $counts = $enrollments->countBy(fn ($item) => $this->bucketKey(Carbon::parse($item->created_at), $dto->granularity));

            return collect($this->bucketKeys($dto->granularity))->map(function ($key) use ($counts) {
                return EnrollmentByMonthDTO::fromQuery((object) [
                    'period' => $key,
                    'total' => $counts->get($key, 0),
                ]);
            });
        }

        $grouped = $enrollments->groupBy(function ($item) {
            $date = Carbon::parse($item->created_at);
            return $date->format('Y-m');
        })->map(function ($items, $key) {
            [$year, $month] = explode('-', $key);
            return (object) [
                'year' => (int) $year,
                'month' => (int) $month,
                'total' => $items->count(),
            ];
        })->sortKeys()->values();

        return $grouped->map(function ($item) {
            return EnrollmentByMonthDTO::fromQuery($item);
        });
    }

    public function getMostCompletedCourses(DashboardRepositoryDTO $dto): Collection
    {
        $courses = UserCoursePivot::join('courses', 'courses.id', '=', 'user_has_courses.course_id')
            ->select('courses.name', 'courses.id', DB::raw('COUNT(*) as completions'))
            ->when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->tenant_id)){
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                if (is_array($dto->course_id)){
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->when($dto->time_range === TimeRange::DAILY->value, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.updated_at', [Carbon::now()->startOfDay(), Carbon::now()->endOfDay()]);
            })
            ->when($dto->time_range === TimeRange::WEEKLY->value, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.updated_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            })
            ->when($dto->time_range === TimeRange::MONTHLY->value, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.updated_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
            })
            ->whereNotNull('user_has_courses.completed_at')
            ->whereNull('user_has_courses.deleted_at')
            ->whereNull('courses.deleted_at')
            ->groupBy('courses.id', 'courses.name')
            ->orderByDesc('completions')
            ->limit(5)
            ->get();

        return $courses->map(function ($item) {
            return MostCompletedCourseDTO::fromQuery($item);
        });
    }

    public function getUserActivityByRange(DashboardRepositoryDTO $dto): Collection
    {
        $startDate = Carbon::now()->subMonths(6)->startOfMonth();
        $endDate = Carbon::now()->endOfMonth();

        // "Active" = touched a lesson (user_progress row created or advanced)
        // that month — updated_at over created_at so re-watching/continuing
        // a lesson counts as activity too, not just first-touch. No
        // whereNull('deleted_at') here: unlike the other tables in this
        // repository, `user_progress` doesn't actually have that column in
        // this database, despite its original migration declaring
        // softDeletes() — filtering on it 500s (confirmed live).
        $activity = UserProgress::
            select('user_id', 'updated_at')
            ->when($dto->tenant_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto) {
                    if (is_array($dto->tenant_id)) {
                        $subQuery->whereIn('tenant_id', $dto->tenant_id);
                    } else {
                        $subQuery->where('tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->customer_id, function ($query) use ($dto){
                $query->whereHas('user', function ($subQuery) use ($dto){
                    if (is_array($dto->customer_id)){
                        $subQuery->whereIn('customer_id', $dto->customer_id);
                    } else {
                        $subQuery->where('customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('user.courses', function ($subQuery) use ($dto){
                    if (is_array($dto->course_id)){
                        $subQuery->whereIn('courses.id', $dto->course_id);
                    } else {
                        $subQuery->where('courses.id', $dto->course_id);
                    }
                });
            })
            ->when($dto->granularity, function ($query) use ($dto){
                $query->whereBetween('updated_at', $this->granularityWindow($dto->granularity));
            })
            ->when(!$dto->granularity && $dto->time_range === TimeRange::DAILY->value, function ($query) use ($dto){
                $query->whereBetween('updated_at', [Carbon::now()->startOfDay(), Carbon::now()->endOfDay()]);
            })
            ->when(!$dto->granularity && $dto->time_range === TimeRange::WEEKLY->value, function ($query) use ($dto){
                $query->whereBetween('updated_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            })
            ->when(!$dto->granularity && $dto->time_range === TimeRange::MONTHLY->value, function ($query) use ($dto){
                $query->whereBetween('updated_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
            })
            ->when(!$dto->granularity && !$dto->time_range, function ($query) use ($dto){
                $query->whereBetween('updated_at', [Carbon::now()->subMonths(6)->startOfMonth(), Carbon::now()->endOfMonth()]);
            })
            ->get();

        if ($dto->granularity) {
            $usersByBucket = $activity->groupBy(fn ($item) => $this->bucketKey(Carbon::parse($item->updated_at), $dto->granularity));

            return collect($this->bucketKeys($dto->granularity))->map(function ($key) use ($usersByBucket) {
                return UserActivityByMonthDTO::fromQuery((object) [
                    'month' => $key,
                    'active_users' => $usersByBucket->has($key) ? $usersByBucket->get($key)->pluck('user_id')->unique()->count() : 0,
                ]);
            });
        }

        $grouped = $activity->groupBy(function ($item) {
            return Carbon::parse($item->updated_at)->format('Y-m');
        })->map(function ($items, $key) {
            return (object) [
                'month' => $key,
                'active_users' => $items->pluck('user_id')->unique()->count(),
            ];
        })->sortKeys()->values();

        return $grouped->map(function ($item) {
            return UserActivityByMonthDTO::fromQuery($item);
        });
    }

    /**
     * How far back each granularity looks: 30 days, 12 weeks (Monday to Sunday) or 6 months,
     * always up to the end of the current day/week/month.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function granularityWindow(string $granularity): array
    {
        $now = Carbon::now();

        return match ($granularity) {
            TimeRange::DAILY->value => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            TimeRange::WEEKLY->value => [$now->copy()->subWeeks(11)->startOfWeek(), $now->copy()->endOfWeek()],
            default => [$now->copy()->subMonths(5)->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    /**
     * Label of the bucket a date falls in: the day (Y-m-d), the Monday of its week (Y-m-d) or the month (Y-m).
     */
    private function bucketKey(Carbon $date, string $granularity): string
    {
        return match ($granularity) {
            TimeRange::DAILY->value => $date->format('Y-m-d'),
            TimeRange::WEEKLY->value => $date->copy()->startOfWeek()->format('Y-m-d'),
            default => $date->format('Y-m'),
        };
    }

    /**
     * Every bucket label of the window, oldest first, so empty days/weeks/months show up as zero.
     *
     * @return array<int, string>
     */
    private function bucketKeys(string $granularity): array
    {
        [$start, $end] = $this->granularityWindow($granularity);
        $keys = [];

        for ($cursor = $start->copy(); $cursor->lte($end); ) {
            $keys[] = $this->bucketKey($cursor, $granularity);
            $cursor = match ($granularity) {
                TimeRange::DAILY->value => $cursor->addDay(),
                TimeRange::WEEKLY->value => $cursor->addWeek(),
                default => $cursor->addMonth(),
            };
        }

        return $keys;
    }
}
