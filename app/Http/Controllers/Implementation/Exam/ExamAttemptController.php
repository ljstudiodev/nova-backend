<?php

namespace App\Http\Controllers\Implementation\Exam;

use App\Actions\Contracts\IsToCompleteCourseActionInterface;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExamAttempt\ExamAttemptCreateRequest;
use App\Http\Requests\ExamAttempt\ExamAttemptDeleteRequest;
use App\Http\Requests\ExamAttempt\ExamAttemptListRequest;
use App\Http\Requests\ExamAttempt\ExamAttemptShowRequest;
use App\Http\Requests\ExamAttempt\ExamAttemptUpdateRequest;
use App\Http\Resources\ExamAttemptResource;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use App\Services\Contracts\Exam\ExamAttemptServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\ExamAttempt\ExamAttemptRestoreRequest;

class ExamAttemptController extends Controller
{
    private ExamAttemptServiceInterface $examAttemptService;
    private IsToCompleteCourseActionInterface $isCompleteCourseAction;
    private ExamRepositoryInterface $examRepository;
    public function __construct(
        ExamAttemptServiceInterface $examAttemptService,
        IsToCompleteCourseActionInterface $isCompleteCourseAction,
        ExamRepositoryInterface $examRepository
    ){
        $this->examAttemptService = $examAttemptService;
        $this->isCompleteCourseAction = $isCompleteCourseAction;
        $this->examRepository = $examRepository;
    }

    /**
     * @param ExamAttemptListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get(
     *      path="/api/exam-attempts/list",
     *      tags={"ExamAttempts"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Exam Attempts",
     *      @OA\Parameter(
     *          name="user_id",
     *          in="query",
     *          required=false,
     *          description="Filter by user ID (integer or array of integers)",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="exam_id",
     *          in="query",
     *          required=false,
     *          description="Filter by exam ID (integer or array of integers)",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="attempt_number[]",
     *          in="query",
     *          required=false,
     *          description="Range [min, max] e.g. attempt_number[]=1&attempt_number[]=5",
     *          @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="integer", example=1))
     *      ),
     *      @OA\Parameter(
     *          name="score[]",
     *          in="query",
     *          required=false,
     *          description="Range [min, max] e.g. score[]=0&score[]=100",
     *          @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="integer", example=0))
     *      ),
     *      @OA\Parameter(
     *          name="passed",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="boolean", example=true)
     *      ),
     *      @OA\Parameter(
     *          name="started_at[]",
     *          in="query",
     *          required=false,
     *          description="Date range [from, to] e.g. started_at[]=2024-01-01&started_at[]=2024-12-31",
     *          @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date", example="2024-01-01"))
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
     *          @OA\Schema(type="string", enum={"id","user_id","exam_id","attempt_number","score","passed","started_at","completed_at"}, example="score")
     *      ),
     *      @OA\Parameter(
     *          name="orderDirection",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", enum={"ASC","DESC"}, example="DESC")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="user", type="object"),
     *                  @OA\Property(property="exam", type="object"),
     *                  @OA\Property(property="attempt_number", type="integer", example=1),
     *                  @OA\Property(property="score", type="integer", example=85),
     *                  @OA\Property(property="passed", type="boolean", example=true),
     *                  @OA\Property(property="answers", type="string", description="JSON string with answers"),
     *                  @OA\Property(property="started_at", type="string", format="date-time", example="2024-01-01T10:00:00Z"),
     *                  @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-01-01T11:00:00Z")
     *              )
     *          )
     *      ),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(ExamAttemptListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = ExamAttemptServiceDTO::fromArray($request->validated());
        return ExamAttemptResource::collection($this->examAttemptService->list($dto));
    }

    /**
     * @param ExamAttemptListRequest $request
     * @param int $id
     * @return ExamAttemptResource
     * @OA\Get(
     *      path="/api/exam-attempts/{id}",
     *      tags={"ExamAttempts"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Exam Attempt",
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
     *              @OA\Property(property="exam", type="object"),
     *              @OA\Property(property="attempt_number", type="integer", example=1),
     *              @OA\Property(property="score", type="integer", example=85),
     *              @OA\Property(property="passed", type="boolean", example=true),
     *              @OA\Property(property="answers", type="string", description="JSON string with answers"),
     *              @OA\Property(property="started_at", type="string", format="date-time", example="2024-01-01T10:00:00Z"),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-01-01T11:00:00Z")
     *          )
     *      ),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(ExamAttemptShowRequest $request, int $id): ExamAttemptResource{
        $this->validateHeaders($request);
        return new ExamAttemptResource($this->examAttemptService->show($id));
    }

    /**
     * @param ExamAttemptCreateRequest $request
     * @return ExamAttemptResource
     * @OA\Post(
     *      path="/api/exam-attempts/create",
     *      tags={"ExamAttempts"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Exam Attempt",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"user_id","exam_id","attempt_number","score","passed","answers","started_at"},
     *              @OA\Property(property="user_id", type="integer", example=1),
     *              @OA\Property(property="exam_id", type="integer", example=1),
     *              @OA\Property(property="attempt_number", type="integer", example=1),
     *              @OA\Property(property="score", type="integer", example=85),
     *              @OA\Property(property="passed", type="boolean", example=true),
     *              @OA\Property(property="answers", type="string", description="JSON string with the answers"),
     *              @OA\Property(property="started_at", type="string", format="date-time", example="2024-01-01T10:00:00Z"),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-01-01T11:00:00Z")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="user", type="object"),
     *              @OA\Property(property="exam", type="object"),
     *              @OA\Property(property="attempt_number", type="integer", example=1),
     *              @OA\Property(property="score", type="integer", example=85),
     *              @OA\Property(property="passed", type="boolean", example=true),
     *              @OA\Property(property="answers", type="string"),
     *              @OA\Property(property="started_at", type="string", format="date-time", example="2024-01-01T10:00:00Z"),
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
    public function create(ExamAttemptCreateRequest $request): ExamAttemptResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = ExamAttemptServiceDTO::fromArray(array_merge($request->validated(), ['attempt_number' => 1]));
        $examAttempt = $this->examAttemptService->create($dto, $this->isCompleteCourseAction, $this->examRepository);

        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => $request->ip(),
            'exam_attempt_id' => $examAttempt->id
        ]);

        return new ExamAttemptResource($examAttempt);
    }

    /**
     * @param ExamAttemptUpdateRequest $request
     * @param int $id
     * @return ExamAttemptResource
     * @OA\Patch(
     *      path="/api/exam-attempts/{id}",
     *      tags={"ExamAttempts"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Exam Attempt",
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
     *              @OA\Property(property="exam_id", type="integer", nullable=true, example=1),
     *              @OA\Property(property="attempt_number", type="integer", nullable=true, example=2),
     *              @OA\Property(property="score", type="integer", nullable=true, example=90),
     *              @OA\Property(property="passed", type="boolean", nullable=true, example=true),
     *              @OA\Property(property="answers", type="string", nullable=true, description="JSON string with answers"),
     *              @OA\Property(property="started_at", type="string", format="date-time", nullable=true, example="2024-01-01T10:00:00Z"),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-01-01T11:00:00Z")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="user", type="object"),
     *              @OA\Property(property="exam", type="object"),
     *              @OA\Property(property="attempt_number", type="integer", example=2),
     *              @OA\Property(property="score", type="integer", example=90),
     *              @OA\Property(property="passed", type="boolean", example=true),
     *              @OA\Property(property="answers", type="string"),
     *              @OA\Property(property="started_at", type="string", format="date-time", example="2024-01-01T10:00:00Z"),
     *              @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example="2024-01-01T11:00:00Z")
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
    public function update(ExamAttemptUpdateRequest $request, int $id): ExamAttemptResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = ExamAttemptServiceDTO::fromArray($request->validated());
        $examAttempt = $this->examAttemptService->update($dto, $id, $this->isCompleteCourseAction, $this->examRepository);

        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::UPDATE->value,
            'ip_address' => $request->ip(),
            'exam_attempt_id' => $examAttempt->id
        ]);

        return new ExamAttemptResource($examAttempt);
    }

    /**
     * @param ExamAttemptListRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/exam-attempts/{id}",
     *      tags={"ExamAttempts"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Exam Attempt",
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
    public function delete(ExamAttemptDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $examAttempt = $this->examAttemptService->delete($id);

        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::DELETE->value,
            'ip_address' => $request->ip(),
            'exam_attempt_id' => $examAttempt->id
        ]);

        return response()->json(null, 204);
    }

    /**
     * @param ExamAttemptRestoreRequest $request
     * @param int $id
     * @return ExamAttemptResource
     * @OA\Post(
     *      path="/api/exam-attempts/{id}/restore",
     *      tags={"ExamAttempts"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore ExamAttempt",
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
     *              @OA\Property(property="message", type="string", example="ExamAttempt 1 is not deleted.")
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
    public function restore(ExamAttemptRestoreRequest $request, int $id): ExamAttemptResource
    {
        $this->validateHeaders($request);

        return new ExamAttemptResource($this->examAttemptService->restore($id));
    }
}
