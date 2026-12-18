<?php

namespace App\Http\Controllers\Implementation\User;

use App\Actions\Contracts\IsToCompleteCourseActionInterface;
use App\DTO\Service\User\UserProgressServiceDTO;
use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserProgress\UserProgressCreateRequest;
use App\Http\Requests\UserProgress\UserProgressDeleteRequest;
use App\Http\Requests\UserProgress\UserProgressListRequest;
use App\Http\Requests\UserProgress\UserProgressShowRequest;
use App\Http\Requests\UserProgress\UserProgressUpdateRequest;
use App\Http\Resources\UserProgressResource;
use App\Services\Contracts\User\UserProgressServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\UserProgress\UserProgressRestoreRequest;

class UserProgressController extends Controller
{
    private UserProgressServiceInterface $userProgressService;
    private IsToCompleteCourseActionInterface $isCompleteCourseAction;
    public function __construct(UserProgressServiceInterface $userProgressService, IsToCompleteCourseActionInterface $isCompleteCourseAction)
    {
        $this->userProgressService = $userProgressService;
        $this->isCompleteCourseAction = $isCompleteCourseAction;
    }

    /**
     * @param UserProgressListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get(
     *      path="/api/users-progress/list",
     *      tags={"UserProgress"},
     *      security={{"bearerAuth":{}}},
     *      summary="List User Progress",
     *      @OA\Parameter(
     *          name="user_id",
     *          in="query",
     *          required=false,
     *          description="Filter by user ID (integer or array of integers)",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="lesson_id",
     *          in="query",
     *          required=false,
     *          description="Filter by lesson ID (integer or array of integers)",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="is_complete",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="boolean", example=true)
     *      ),
     *      @OA\Parameter(
     *          name="completed_at[]",
     *          in="query",
     *          required=false,
     *          description="Date range [from, to] e.g. completed_at[]=2024-01-01&completed_at[]=2024-12-31",
     *          @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date", example="2024-01-01"))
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
     *          @OA\Schema(type="string", enum={"name","created_by","created_at","updated_at"}, example="created_at")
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
     *                  @OA\Property(property="user", type="object"),
     *                  @OA\Property(property="lesson", type="object"),
     *                  @OA\Property(property="is_completed", type="boolean", example=false),
     *                  @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-06-01T10:00:00Z")
     *              )
     *          )
     *      ),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(UserProgressListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $dto = UserProgressServiceDTO::fromArray($request->validated());
        return UserProgressResource::collection($this->userProgressService->list($dto));
    }

    /**
     * @param UserProgressListRequest $request
     * @param int $id
     * @return UserProgressResource
     * @OA\Get(
     *      path="/api/users-progress/{id}",
     *      tags={"UserProgress"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show User Progress",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="user", type="object"),
     *              @OA\Property(property="lesson", type="object"),
     *              @OA\Property(property="is_completed", type="boolean", example=false),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-06-01T10:00:00Z")
     *          )
     *      ),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(UserProgressShowRequest $request, int $id): UserProgressResource{
        $this->validateHeaders($request);
        return new UserProgressResource($this->userProgressService->show($id));
    }

    /**
     * @param UserProgressCreateRequest $request
     * @return UserProgressResource
     * @OA\Post(
     *      path="/api/users-progress/create",
     *      tags={"UserProgress"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create User Progress",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"user_id","lesson_id"},
     *              @OA\Property(property="user_id", type="integer", example=1),
     *              @OA\Property(property="lesson_id", type="integer", example=1),
     *              @OA\Property(property="is_complete", type="boolean", nullable=true, example=false),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-06-01T10:00:00Z")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="user", type="object"),
     *              @OA\Property(property="lesson", type="object"),
     *              @OA\Property(property="is_completed", type="boolean", example=false),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example=null)
     *          )
     *      ),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function create(UserProgressCreateRequest $request): UserProgressResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = UserProgressServiceDTO::fromArray($request->validated());
        $userProgress = $this->userProgressService->create($dto, $this->isCompleteCourseAction);

        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => $request->ip(),
            'user_progress_id' => $userProgress->id
        ]);

        return new UserProgressResource($userProgress);
    }

    /**
     * @param UserProgressUpdateRequest $request
     * @param int $id
     * @return UserProgressResource
     * @OA\Patch(
     *      path="/api/users-progress/{id}",
     *      tags={"UserProgress"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update User Progress",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="user_id", type="integer", nullable=true, example=1),
     *              @OA\Property(property="lesson_id", type="integer", nullable=true, example=1),
     *              @OA\Property(property="is_complete", type="boolean", nullable=true, example=true),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-06-01T10:00:00Z")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="user", type="object"),
     *              @OA\Property(property="lesson", type="object"),
     *              @OA\Property(property="is_completed", type="boolean", example=true),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-06-01T10:00:00Z")
     *          )
     *      ),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function update(UserProgressUpdateRequest $request, int $id): UserProgressResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = UserProgressServiceDTO::fromArray($request->validated());
        $userProgress = $this->userProgressService->update($dto, $id, $this->isCompleteCourseAction);

        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::UPDATE->value,
            'ip_address' => $request->ip(),
            'user_progress_id' => $userProgress->id
        ]);

        return new UserProgressResource($userProgress);
    }

    /**
     * @param UserProgressListRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/users-progress/{id}",
     *      tags={"UserProgress"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete User Progress",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function delete(UserProgressDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $userProgress = $this->userProgressService->delete($id);

        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::DELETE->value,
            'ip_address' => $request->ip(),
            'user_progress_id' => $userProgress->id
        ]);

        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param UserProgressRestoreRequest $request
     * @param int $id
     * @return UserProgressResource
     * @OA\Post(
     *      path="/api/users-progress/{id}/restore",
     *      tags={"UserProgress"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore UserProgress",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="data", type="object")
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
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
     *          )
     *      ),
     *      @OA\Response(
     *          response=409,
     *          description="Conflict (record is not deleted or a parent record is deleted)",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="UserProgress 1 is not deleted.")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     *  )
     */
    public function restore(UserProgressRestoreRequest $request, int $id): UserProgressResource
    {
        $this->validateHeaders($request);

        return new UserProgressResource($this->userProgressService->restore($id));
    }
}
