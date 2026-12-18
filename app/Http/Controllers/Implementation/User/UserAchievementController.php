<?php

namespace App\Http\Controllers\Implementation\User;

use App\DTO\Service\User\UserAchievementProgressServiceDTO;
use App\DTO\Service\User\UserAchievementServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserAchievementProgressRequest;
use App\Http\Resources\UserAchievementProgressResource;
use App\Services\Contracts\User\UserAchievementServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserAchievementController extends Controller
{
    private UserAchievementServiceInterface $service;
    public function __construct(UserAchievementServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * @param UserAchievementProgressRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *      path="/api/user-achievements/progress",
     *      tags={"Achievements"},
     *      security={{"bearerAuth":{}}},
     *      summary="Achievement progress of a user",
     *      description="For each achievement family (family_key) returns the next level the user has not earned yet, following the order bronze, silver, gold, platinum, with the progress of each rule needed to earn it. All rules are mandatory: the achievement is only granted when every one of them is at 100% (an exams_min_score rule, which has no percent, is met when the user has a passed attempt with score greater than or equal to target). Families whose levels were all earned are omitted, as are inactive achievements. Student: always the progress of the authenticated user (user_id is ignored). Admin and Developer: user_id is required. Other roles receive 403. percent is an integer from 0 to 100, rounded down; a rule with target 0 counts as 100. For rules of metric exams_min_score (target is the minimum score) current and percent are null: the front decides how to display them. The achievements already earned by the user, with earned_at and seen_at, come from GET /api/users/{id}.",
     *      @OA\Parameter(name="user_id", in="query", required=false, description="Required for Admin and Developer. Ignored for Student", @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="array", @OA\Items(
     *              @OA\Property(property="id", type="integer", description="Id of the next achievement of the family", example=2),
     *              @OA\Property(property="family_key", type="string", example="courses"),
     *              @OA\Property(property="name", type="string", example="Ten courses"),
     *              @OA\Property(property="level", type="string", enum={"bronze","silver","gold","platinum"}, example="silver"),
     *              @OA\Property(property="icon_key", type="string", example="trophy"),
     *              @OA\Property(property="background_color", type="string", example="#b91c1c"),
     *              @OA\Property(property="rules", type="array", @OA\Items(
     *                  @OA\Property(property="metric", type="string", enum={"courses_completed","trails_completed","trainings_completed","exams_passed","exams_min_score","video_active_days"}, example="courses_completed"),
     *                  @OA\Property(property="current", type="integer", nullable=true, description="Current value of the metric for the user. Null for exams_min_score", example=3),
     *                  @OA\Property(property="target", type="integer", description="Value needed to earn the achievement (minimum score for exams_min_score)", example=5),
     *                  @OA\Property(property="percent", type="integer", nullable=true, minimum=0, maximum=100, description="Null for exams_min_score", example=60)
     *              ))
     *          ))
     *      )),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getUserAchievementsProgress(UserAchievementProgressRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = UserAchievementProgressServiceDTO::fromArray($request->validated());
        return UserAchievementProgressResource::collection($this->service->progress($dto));
    }
}
