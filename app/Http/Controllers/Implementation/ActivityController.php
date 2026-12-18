<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\ActivityServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Activity\ActivityRequest;
use App\Http\Resources\ActivityResource;
use App\Services\Contracts\ActivityServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityController extends Controller
{
    private ActivityServiceInterface $activityService;
    public function __construct(ActivityServiceInterface $activityService){
        $this->activityService = $activityService;
    }

    /**
     * @param ActivityRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get(
     *      path="/api/activities/list",
     *      tags={"Activities"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Activities",
     *      @OA\Parameter(
     *          name="activity_type",
     *          in="query",
     *          required=false,
     *          description="Filter by activity type (string or array of strings). Accepted values: CREATE, UPDATE, DELETE",
     *          @OA\Schema(type="string", enum={"CREATE","UPDATE","DELETE"}, example="CREATE")
     *      ),
     *      @OA\Parameter(
     *          name="exam_attempt_id",
     *          in="query",
     *          required=false,
     *          description="Filter by exam attempt ID (integer or array of integers)",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="user_progress_id",
     *          in="query",
     *          required=false,
     *          description="Filter by user progress ID (integer or array of integers)",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="payment_id",
     *          in="query",
     *          required=false,
     *          description="Filter by payment ID (integer or array of integers)",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="ip_address",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="192.168.0.1")
     *      ),
     *      @OA\Parameter(
     *          name="perPage",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=15)
     *      ),
     *      @OA\Parameter(
     *          name="orderColumn",
     *          in="query",
     *          required=false,
     *          description="Column to order by",
     *          @OA\Schema(type="string", enum={"activity_type","exam_attempt_id","user_progress_id","payment_id","ip_address"}, example="activity_type")
     *      ),
     *      @OA\Parameter(
     *          name="orderDirection",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", enum={"asc","desc"}, example="desc")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="activity_type", type="string", enum={"CREATE","UPDATE","DELETE"}, example="CREATE"),
     *                  @OA\Property(property="exam_attempt", type="object", nullable=true),
     *                  @OA\Property(property="user_progress", type="object", nullable=true),
     *                  @OA\Property(property="payment", type="object", nullable=true),
     *                  @OA\Property(property="ip_address", type="string", example="192.168.0.1"),
     *                  @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Malformed Request")
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="User Unauthorized")
     *          )
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Forbidden Access")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     * )
     */
    public function list(ActivityRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = ActivityServiceDTO::fromArray($request->validated());
        return ActivityResource::collection($this->activityService->list($dto));
    }
}
