<?php

namespace App\Repositories\Implementation\User;

use App\DTO\Repository\Payment\PaymentSyncUserCourseRepositoryDTO;
use App\DTO\Repository\Trail\TrailCoursesRepositoryDTO;
use App\DTO\Repository\User\UserCoursesFiltersRepositoryDTO;
use App\DTO\Response\User\UserCoursesResponseDTO;
use App\DTO\Response\User\UserCoursesTrainingsResponseDTO;
use App\Models\Training;
use App\Models\User;
use App\Models\UserCoursePivot;
use App\Repositories\Contracts\User\UserCoursesRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UserCoursesRepository implements UserCoursesRepositoryInterface
{
    /**
     * Get user courses with trainings information
     *
     * @param UserCoursesFiltersRepositoryDTO $dto
     * @param int $userId
     * @return LengthAwarePaginator
     */
    public function getUserCoursesTrainings(UserCoursesFiltersRepositoryDTO $dto, int $userId): LengthAwarePaginator|Collection
    {
        $query = DB::table('user_has_courses')
            ->select([
                'user_has_courses.user_id as user_id',
                'user_has_courses.vendor_id as vendor_id',
                'trainings.id as training_id',
                'trainings.name as training_name',
                'courses.id as course_id',
                'courses.name as course_name',
                'courses.price as course_price',
                'courses.thumbnail_path as thumbnail_path',
            ])
            ->join('courses', 'courses.id', '=', 'user_has_courses.course_id')
            ->join('trainings', 'trainings.id', '=', 'courses.training_id')
            ->where('user_has_courses.user_id', $userId)
            ->whereNull('user_has_courses.deleted_at')
            ->when($dto->created_at, function ($query) use ($dto) {
                $query->whereBetween('user_has_courses.created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto) {
                $query->whereBetween('user_has_courses.updated_at', $dto->updated_at);
            })
            ->when($dto->completed_at, function ($query) use ($dto) {
                $query->whereBetween('user_has_courses.completed_at', $dto->completed_at);
            })
            ->orderBy($dto->orderColumn ?? 'user_has_courses.id', $dto->orderDirection->value ?? 'ASC');

        if ($dto->perPage == 'all') {
            return $query->get()->map(function ($item) {
                return UserCoursesTrainingsResponseDTO::fromQuery($item);
            });
        }

        $paginator = $query->paginate($dto->perPage ?? 10);
        $paginator->setCollection($paginator->getCollection()->map(function ($item){
            return UserCoursesTrainingsResponseDTO::fromQuery($item);
        }));

        return $paginator;
    }

    /**
     * Get user courses with filters
     *
     * @param UserCoursesFiltersRepositoryDTO $dto
     * @param int $userId
     * @return LengthAwarePaginator
     */
    public function getUserCourses(UserCoursesFiltersRepositoryDTO $dto, int $userId): LengthAwarePaginator|Collection
    {
        $query = DB::table('user_has_courses')
            ->select([
                DB::raw('user_has_courses.user_id'),
                DB::raw('user_has_courses.vendor_id'),
                DB::raw('user_has_courses.course_id'),
                DB::raw('user_has_courses.completed_at'),
                DB::raw('user_has_courses.created_at'),
                DB::raw('user_has_courses.updated_at'),
                DB::raw('courses.name as course_name'),
                DB::raw('courses.price as course_price'),
                DB::raw('courses.thumbnail_path as thumbnail_path'),
                DB::raw('exams.id as exam_id'),
                DB::raw('exams.name as exam_name'),
                DB::raw('exams.is_active as exam_is_active'),
            ])
            ->join('courses', 'courses.id', '=', 'user_has_courses.course_id')
            ->leftJoin('exams', function ($join) {
                $join->on('exams.course_id', '=', 'courses.id')
                    ->whereNull('exams.node_id')
                    ->whereNull('exams.deleted_at');
            })
            ->where('user_has_courses.user_id', $userId)
            ->whereNull('user_has_courses.deleted_at')
            ->when($dto->course_id, function ($query) use ($dto){
                $query->where('user_has_courses.course_id', $dto->course_id);
            })
            ->when($dto->vendor_id, function ($query) use ($dto){
                $query->where('user_has_courses.vendor_id', $dto->vendor_id);
            })
            ->when($dto->completed_at !== null, function ($query) use ($dto) {
                $query->whereBetween('user_has_courses.completed_at', $dto->completed_at);
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('user_has_courses.updated_at', $dto->updated_at);
            });

        if ($dto->perPage == 'all') {
            return $query->get()->map(function ($item) {
                return UserCoursesResponseDTO::fromQuery($item);
            });
        }

        $paginator = $query->paginate($dto->perPage ?? 10);
        $paginator->setCollection($paginator->getCollection()->map(function ($item){
            return UserCoursesResponseDTO::fromQuery($item);
        }));

        return $paginator;
    }

    public function syncWithPayment(PaymentSyncUserCourseRepositoryDTO $dto): UserCoursePivot{
        return UserCoursePivot::withTrashed()->updateOrCreate(
            [
                'user_id'   => $dto->user_id,
                'course_id' => $dto->course_id,
            ],
            [
                'payment_id' => $dto->payment_id,
            ]
        );
    }

    public function getTrailFromUserCourses(UserCoursesFiltersRepositoryDTO $dto, User $user): \Illuminate\Database\Eloquent\Collection
    {
        return $user->trails()
            ->whereNull('completed_at')
            ->whereHas('courses', fn ($q) => $q->whereIn('courses.id', $dto->course_id))
            ->with('courses')
            ->get();
    }

    public function getCompletedCourseIdsByUser(User $user): Collection
    {
        return $user->courses()
            ->wherePivot('completed_at', '!=', null)
            ->pluck('courses.id');
    }

    public function restoreUserCourse(UserCoursePivot $pivot): void
    {
        $pivot->restore();
    }

    /** Soft delete das matrículas liberadas por este pagamento; devolve quantas foram removidas. */
    public function deleteByPayment(int $paymentId): int
    {
        return UserCoursePivot::where('payment_id', $paymentId)->delete();
    }
}
