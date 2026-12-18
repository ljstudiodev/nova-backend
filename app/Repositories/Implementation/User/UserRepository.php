<?php

namespace App\Repositories\Implementation\User;

use App\DTO\Repository\User\UserCourseCompletedRepositoryDTO;
use App\DTO\Repository\User\UserCoursesRepositoryDTO;
use App\DTO\Repository\User\UserGroupsRepositoryDTO;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\DTO\Repository\User\UserRolesRepositoryDTO;
use App\DTO\Repository\User\UserSignatureRepositoryDTO;
use App\Enums\SubscriptionReasons;
use App\Models\User;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserRepository implements UserRepositoryInterface
{

    private User $userModel;
    private const RELATIONS = ['customer', 'tenant', 'roles', 'groups', 'coursesWithTrashed', 'achievements', 'trails', 'wishList'];

    public function __construct(User $user){
        $this->userModel = $user;
    }

    /**
     * @param UserRepositoryDTO $dto
     * @return User
     */
    public function create(UserRepositoryDTO $dto) :User{
        $data = $dto->toArray();

        return $this->userModel->create($data)->load(self::RELATIONS);
    }

    /**
     * @param UserRepositoryDTO $dtoUser
     * @return LengthAwarePaginator|Collection
     */
    public function getUsers(UserRepositoryDTO $dtoUser): LengthAwarePaginator|Collection{
        $query = $this->userModel
            ->with(self::RELATIONS)
            ->when($dtoUser->name, function ($query) use ($dtoUser){
                $query->where('name', 'LIKE', "%$dtoUser->name%");
            })
            ->when($dtoUser->email, function ($query) use ($dtoUser){
                $query->where('email', 'LIKE', "%$dtoUser->email%");
            })
            ->when($dtoUser->user_doc, function ($query) use ($dtoUser){
                $query->where('user_doc', 'LIKE', "%$dtoUser->user_doc%");
            })
            ->when($dtoUser->professional_register, function ($query) use ($dtoUser){
                $query->where('professional_register', 'LIKE', "%$dtoUser->professional_register%");
            })
            ->when($dtoUser->is_contact_public, function ($query) use ($dtoUser){
                $query->where('is_contact_public', $dtoUser->is_contact_public);
            })
            ->when($dtoUser->phone, function ($query) use ($dtoUser){
                $query->where('phone', 'LIKE', "%$dtoUser->phone%");
            })
            ->when($dtoUser->customer_id, function ($query) use ($dtoUser){
                if(is_array($dtoUser->customer_id)){
                    $query->whereIn('customer_id', $dtoUser->customer_id);
                } else {
                    $query->where('customer_id', $dtoUser->customer_id);
                }
            })
            ->when($dtoUser->tenant_id, function ($query) use ($dtoUser){
                if(is_array($dtoUser->tenant_id)){
                    $query->whereIn('tenant_id', $dtoUser->tenant_id);
                } else {
                    $query->where('tenant_id', $dtoUser->tenant_id);
                }
            })
            ->when($dtoUser->instructor_id, function ($query) use ($dtoUser){
                $query->whereHas('courses', function ($query) use ($dtoUser){
                    $query->where('instructor_id', $dtoUser->instructor_id);
                });
            })
            ->when($dtoUser->courses, function ($query) use ($dtoUser){
                $query->whereHas('courses', function ($q) use ($dtoUser){
                    if (is_array($dtoUser->courses)){
                        $q->whereIn('courses.id', $dtoUser->courses);
                    } else {
                        $q->where('courses.id', $dtoUser->courses);
                    }
                });
            })
            ->when($dtoUser->groups, function ($query) use ($dtoUser){
                $query->whereHas('groups', function ($q) use ($dtoUser){
                    if (is_array($dtoUser->groups)){
                        $q->whereIn('groups.id', $dtoUser->groups);
                    } else {
                        $q->where('groups.id', $dtoUser->groups);
                    }
                });
            })
            ->when($dtoUser->role, function ($query) use ($dtoUser){
                $query->whereHas('roles', function ($q) use ($dtoUser){
                    if (is_array($dtoUser->role)){
                        $q->whereIn('roles.name', $dtoUser->role);
                    } else {
                        $q->where('roles.name', $dtoUser->role);
                    }
                });
            })
            ->when($dtoUser->created_at, function ($query) use ($dtoUser){
                $query->whereBetween('created_at', $dtoUser->created_at);
            })
            ->when($dtoUser->updated_at, function ($query) use ($dtoUser){
                $query->whereBetween('updated_at', $dtoUser->updated_at);
            })
            ->orderBy($dtoUser->orderColumn ?? 'users.id', $dtoUser->orderDirection->value ?? 'ASC');

        return $dtoUser->perPage == 'all'
            ? $query->get()
            : $query->paginate($dtoUser->perPage ?? 10);
    }

    /**
     * @param int $id
     * @return User|null
     */
    public function getUserById(int $id): User
    {
        $user = $this->userModel
            ->with(self::RELATIONS)
            ->findOrFail($id);

        if ($user && $user->courses->isNotEmpty()) {
            $vendorIds = $user->courses->pluck('pivot.vendor_id')->filter()->unique();

            if ($vendorIds->isNotEmpty()) {
                $vendors = $this->userModel->whereIn('id', $vendorIds)->get()->keyBy('id');

                $user->courses->each(function ($course) use ($vendors) {
                    $course->pivot->setRelation('vendor', $vendors->get($course->pivot->vendor_id));
                });
            }
        }

        return $user;
    }

    public function getProfile(int $id): User{
        return $this->userModel
            ->with([
                'courseInstructor' => fn ($q) => $q->latest()->orderByDesc('id')->limit(20),
                'courseInstructor.training.entity',
                'courseInstructor.examActive',
                'courseInstructor.created_by_user',
                'courseInstructor.instructor',
                'courseInstructor.supervisor',
                'newslettersActive' => fn ($q) => $q->latest()->orderByDesc('id')->limit(20),
            ])
            ->withCount([
                'courseInstructor as courses_total',
                'newslettersActive as newsletters_total',
            ])
            ->findOrFail($id);
    }

    public function simpleGetUserById(int $id): User{
        return $this->userModel->findOrFail($id);
    }

    public function getUserByVoucher(string $voucher): ?User
    {
        return $this->userModel->where('voucher', $voucher)->first();
    }

    public function getUserByEmail(string $email): ?User{
        return $this->userModel->where('email', $email)->first();
    }

    /**
     * O mesmo e-mail pode existir com user_doc diferentes (unicidade composta).
     */
    public function getUsersByEmail(string $email): Collection{
        return $this->userModel->where('email', $email)->get();
    }

    /**
     * @param UserRepositoryDTO $dto
     * @param User $user
     * @return User
     */
    public function update(UserRepositoryDTO $dto, User $user): User{
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $user->{$dbColumn} = $dbValue;
        }

        $user->save();
        return $user->load(self::RELATIONS);
    }

    /**
     * @param User $user
     * @return void
     */
    public function delete(User $user): void{
        $user->delete();
    }

    public function hardDelete(User $user): void{
        $user->forceDelete();
    }

    /**
     * @param User $user
     * @param UserGroupsRepositoryDTO $dto
     * @return void
     */
    public function syncUserGroups(User $user, UserGroupsRepositoryDTO $dto): void
    {
        $user->groups()->sync($dto->groups);
    }

    /**
     * @param User $user
     * @param UserRolesRepositoryDTO $dto
     * @return void
     */
    public function createUserRoles(User $user, UserRolesRepositoryDTO $dto): void
    {
        $user->assignRole($dto->role);
    }

    /**
     * @param User $user
     * @param UserRolesRepositoryDTO $dto
     * @return void
     */
    public function syncUserRoles(User $user, UserRolesRepositoryDTO $dto): void
    {
        $user->syncRoles($dto->role);
    }

    /**
     * @param User $user
     * @param UserCoursesRepositoryDTO $dto
     * @return void
     */
    public function syncUserCourses(User $user, UserCoursesRepositoryDTO $dto): void
    {
        $incoming    = $dto->toArray();
        $incomingIds = array_keys($incoming);

        DB::transaction(function () use ($user, $incoming, $incomingIds) {
            $now = Carbon::now();

            $user->coursesWithInactive()->newPivotQuery()
                ->whereNull('deleted_at')
                ->whereNotIn('course_id', $incomingIds)
                ->update(['deleted_at' => $now, 'updated_at' => $now]);

            $user->coursesWithInactive()->newPivotQuery()
                ->whereNotNull('deleted_at')
                ->whereIn('course_id', $incomingIds)
                ->update(['deleted_at' => null, 'updated_at' => $now]);

            $user->courses()->syncWithoutDetaching($incoming);
        });
    }

    /**
     * @param User $user
     * @param UserCourseCompletedRepositoryDTO $dto
     * @return User
     */
    public function markCourseCompleted(User $user, UserCourseCompletedRepositoryDTO $dto): User
    {
        foreach ($dto->courseIds as $courseId){
            $user->courses()->updateExistingPivot($courseId, [
                'completed_at' => Carbon::now()->format('Y-m-d H:i:s')
            ]);
        }

        return $user->load(self::RELATIONS);
    }

    /**
     * @param User $user
     * @param UserSignatureRepositoryDTO $dto
     * @return void
     */
    public function syncUserSignature(User $user, UserSignatureRepositoryDTO $dto): void
    {
        $user->signature()->updateOrCreate(
            [],
            ['signature' => $dto->signature]
        );
    }

    /**
     * @param User $user
     * @return Collection
     */
    public function getUserCoursesCompleted(User $user): Collection
    {
        return $user->courses()
            ->withPivot('completed_at')
            ->whereNotNull('user_has_courses.completed_at')->get();
    }

    /**
     * @param User $user
     * @return Collection
     */
    public function getUserTrailsCompleted(User $user): Collection
    {
        return $user
            ->trails()
            ->whereNotNull('trails.completed_at')->get();
    }

    /**
     * @param User $user
     * @return Collection
     */
    public function getUserExamAttemptPassed(User $user): Collection
    {
        return $user->examAttempts()->where('exam_attempts.passed', true)->get();
    }

    /**
     * @param User $user
     * @param int $courseId
     * @return Collection
     */
    public function getUserCoursesByCourseId(User $user, int $courseId): Collection
    {
        return $user->courses()->where('courses.id', $courseId)->get();
    }

    /**
     * @param User $user
     * @return int
     */
    public function countUserCoursesCompleted(User $user): int
    {
        return $user->courses()->wherePivotNotNull('user_has_courses.completed_at')->count();
    }

    /**
     * @param User $user
     * @return int
     */
    public function countUserTrailsCompleted(User $user): int
    {
        return $user->trails()->whereNotNull('trails.completed_at')->count();
    }

    /**
     * @param User $user
     * @return int
     */
    public function countUserExamAttemptsPassed(User $user): int
    {
        return $user->examAttempts()->where('exam_attempts.passed', true)->count();
    }

    /**
     * @param User $user
     * @param int $metric
     * @return int
     */
    public function countUserExamAttemptsPassedWithMinScore(User $user, int $metric): int
    {
        return $user->examAttempts()
            ->where('exam_attempts.passed', true)
            ->where('exam_attempts.score', '>=', $metric)
            ->count();
    }

    /**
     * @param User $user
     * @return int
     */
    public function countUserProgressDaily(User $user): int
    {
        return $user->activities()->distinct()->count(DB::raw('DATE(activities.created_at)'));
    }

    /**
     * @param int $id
     * @return User
     */
    public function getUserByIdWithTrashed(int $id): User
    {
        return $this->userModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param int $id
     * @return User
     */
    public function getOnlyTrashedUsers(int $id): User
    {
        return $this->userModel->onlyTrashed()->findOrFail($id);
    }

    /**
     * @param User $record
     * @return User
     */
    public function restore(User $record): User
    {
        $record->restore();

        return $this->getUserById($record->id);
    }

    public function deleteUserSubscriptionsFollower(User $user, ?SubscriptionReasons $reason = null): void
    {
        $user->subscriptionsFollower()
            ->when($reason, function ($query, $reason) {
                $query->where('reason', $reason);
            })
            ->delete();
    }

    public function deleteUserSubscriptionsPublisher(User $user, ?SubscriptionReasons $reason = null): void
    {
        $user->subscriptionsPublisher()
            ->when($reason, function ($query, $reason) {
                $query->where('reason', $reason);
            })
            ->delete();
    }
}
