<?php

namespace App\Http\Controllers\Implementation\Achievement;

use App\DTO\Service\Achievement\AchievementCriteriaServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\AchievementCriteria\AchievementCriteriaCreateRequest;
use App\Http\Requests\AchievementCriteria\AchievementCriteriaDeleteRequest;
use App\Http\Requests\AchievementCriteria\AchievementCriteriaListRequest;
use App\Http\Requests\AchievementCriteria\AchievementCriteriaShowRequest;
use App\Http\Requests\AchievementCriteria\AchievementCriteriaUpdateRequest;
use App\Http\Resources\AchievementCriteriaResource;
use App\Services\Implementation\Achievement\AchievementCriteriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\AchievementCriteria\AchievementCriteriaRestoreRequest;

class AchievementCriteriaController extends Controller
{
    private AchievementCriteriaService $achievementCriteriaService;
    public function __construct(AchievementCriteriaService $achievementCriteriaService){
        $this->achievementCriteriaService = $achievementCriteriaService;
    }

    public function list(AchievementCriteriaListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = AchievementCriteriaServiceDTO::fromArray($request->validated());
        return AchievementCriteriaResource::collection($this->achievementCriteriaService->list($dto));
    }

    public function show(AchievementCriteriaShowRequest $request, int $id): AchievementCriteriaResource{
        $this->validateHeaders($request);
        return new AchievementCriteriaResource($this->achievementCriteriaService->show($id));
    }

    /**
     * @OA\Post (
     *      path="/api/achievements-criteria/create",
     *      tags={"Achievement Criteria"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Achievement Criteria",
     *      description="All criteria of an achievement are mandatory: it is only granted when every rule is at 100% (see GET /api/user-achievements/progress; an exams_min_score rule is met by a passed attempt with score greater than or equal to target_value). Without course_id, trail_id, training_id or exam_id the criterion counts the user total. With one of them it refers to that item only: send at most one, target_value must be 1 and the metric must match (course_id: courses_completed; trail_id: trails_completed; training_id: trainings_completed; exam_id: exams_passed). exams_min_score and video_active_days do not accept an item. The combination achievement_id + metric + target_value is unique (deleted criteria included).",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"achievement_id","metric","target_value"},
     *          @OA\Property(property="achievement_id", type="integer", example=1),
     *          @OA\Property(property="metric", type="string", enum={"courses_completed","trails_completed","trainings_completed","exams_passed","exams_min_score","video_active_days"}, example="courses_completed"),
     *          @OA\Property(property="target_value", type="integer", example=1, description="Must be 1 when an item is sent"),
     *          @OA\Property(property="course_id", type="integer", nullable=true, example=10),
     *          @OA\Property(property="trail_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="training_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="exam_id", type="integer", nullable=true, example=null)
     *      )),
     *      @OA\Response(response=201, description="Created", @OA\JsonContent(@OA\Property(property="data", type="object"))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="A criterion for a specific item must have a target_value of 1."))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function create(AchievementCriteriaCreateRequest $request): AchievementCriteriaResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = AchievementCriteriaServiceDTO::fromArray($request->validated());
        return new AchievementCriteriaResource($this->achievementCriteriaService->create($dto));
    }

    /**
     * @OA\Patch (
     *      path="/api/achievements-criteria/{id}",
     *      tags={"Achievement Criteria"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Achievement Criteria",
     *      description="Without course_id, trail_id, training_id or exam_id the criterion counts the user total. With one of them it refers to that item only: send at most one, target_value must be 1 and the metric must match (course_id: courses_completed; trail_id: trails_completed; training_id: trainings_completed; exam_id: exams_passed). exams_min_score and video_active_days do not accept an item. The combination achievement_id + metric + target_value is unique (deleted criteria included). The rules apply to the resulting criterion, not only to the fields sent: send an item as null to remove it.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          @OA\Property(property="achievement_id", type="integer", example=1),
     *          @OA\Property(property="metric", type="string", enum={"courses_completed","trails_completed","trainings_completed","exams_passed","exams_min_score","video_active_days"}, example="courses_completed"),
     *          @OA\Property(property="target_value", type="integer", example=1, description="Must be 1 when an item is sent"),
     *          @OA\Property(property="course_id", type="integer", nullable=true, example=10),
     *          @OA\Property(property="trail_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="training_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="exam_id", type="integer", nullable=true, example=null)
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object"))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="A criterion for a specific item must have a target_value of 1."))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function update(AchievementCriteriaUpdateRequest $request, int $id): AchievementCriteriaResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = AchievementCriteriaServiceDTO::fromArray($request->validated());
        return new AchievementCriteriaResource($this->achievementCriteriaService->update($dto, $id));
    }

    public function delete(AchievementCriteriaDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->achievementCriteriaService->delete($id);
        return response()->json(null, 204);
    }

    public function restore(AchievementCriteriaRestoreRequest $request, int $id): AchievementCriteriaResource
    {
        $this->validateHeaders($request);

        return new AchievementCriteriaResource($this->achievementCriteriaService->restore($id));
    }
}
