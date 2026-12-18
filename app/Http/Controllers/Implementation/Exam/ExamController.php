<?php

namespace App\Http\Controllers\Implementation\Exam;

use App\DTO\Service\Exam\ExamServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\ExamCreateRequest;
use App\Http\Requests\Exam\ExamDeleteRequest;
use App\Http\Requests\Exam\ExamListRequest;
use App\Http\Requests\Exam\ExamShowRequest;
use App\Http\Requests\Exam\ExamUpdateRequest;
use App\Http\Resources\ExamResource;
use App\Services\Contracts\Exam\ExamServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Exam\ExamRestoreRequest;

class ExamController extends Controller
{
    private ExamServiceInterface $examService;
    public function __construct(ExamServiceInterface $examService){
        $this->examService = $examService;
    }

    /**
     * @OA\Get(
     *      path="/api/exams/list",
     *      tags={"Exams"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Exams",
     *      @OA\Parameter(name="name", in="query", required=false, @OA\Schema(type="string", example="Final Exam")),
     *      @OA\Parameter(name="description", in="query", required=false, @OA\Schema(type="string")),
     *      @OA\Parameter(name="course_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="node_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="is_active", in="query", required=false, @OA\Schema(type="boolean", example=true)),
     *      @OA\Parameter(name="max_attempts", in="query", required=false, @OA\Schema(type="integer", example=3)),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"id","name","description","course_id","node_id","duration_minutes","passing_score","max_attempts","is_active"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="name", type="string", example="Final Exam"),
     *          @OA\Property(property="description", type="string", example="End of module exam"),
     *          @OA\Property(property="course_id", type="integer", example=1),
     *          @OA\Property(property="node_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="duration_minutes", type="integer", example=60),
     *          @OA\Property(property="passing_score", type="integer", example=7),
     *          @OA\Property(property="max_attempts", type="integer", example=3),
     *          @OA\Property(property="is_active", type="boolean", example=true)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(ExamListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = ExamServiceDTO::fromArray($request->validated());
        return ExamResource::collection($this->examService->list($dto));
    }

    /**
     * @OA\Get(
     *      path="/api/exams/{id}",
     *      tags={"Exams"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Exam",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="name", type="string", example="Final Exam"),
     *          @OA\Property(property="description", type="string", example="End of module exam"),
     *          @OA\Property(property="course_id", type="integer", example=1),
     *          @OA\Property(property="node_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="duration_minutes", type="integer", example=60),
     *          @OA\Property(property="passing_score", type="integer", example=7),
     *          @OA\Property(property="max_attempts", type="integer", example=3),
     *          @OA\Property(property="is_active", type="boolean", example=true)
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(ExamShowRequest $request, int $id): ExamResource{
        $this->validateHeaders($request);
        return new ExamResource($this->examService->show($id));
    }

    /**
     * @OA\Post(
     *      path="/api/exams/create",
     *      tags={"Exams"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Exam",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"name","description","created_by","duration_minutes","passing_score","max_attempts","is_active"},
     *          @OA\Property(property="name", type="string", example="Final Exam"),
     *          @OA\Property(property="description", type="string", example="End of module exam"),
     *          @OA\Property(property="created_by", type="integer", example=1),
     *          @OA\Property(property="course_id", type="integer", nullable=true, example=1, description="Required if node_id is not provided"),
     *          @OA\Property(property="node_id", type="integer", nullable=true, example=null, description="Required if course_id is not provided"),
     *          @OA\Property(property="duration_minutes", type="integer", example=60),
     *          @OA\Property(property="passing_score", type="integer", example=7.0),
     *          @OA\Property(property="max_attempts", type="integer", example=3),
     *          @OA\Property(property="is_active", type="boolean", example=true)
     *      )),
     *      @OA\Response(response=201, description="Created", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function create(ExamCreateRequest $request): ExamResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);;
        $dto = ExamServiceDTO::fromArray($request->validated());
        return new ExamResource($this->examService->create($dto));
    }

    /**
     * @OA\Patch(
     *      path="/api/exams/{id}",
     *      tags={"Exams"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Exam",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          @OA\Property(property="name", type="string", example="Final Exam"),
     *          @OA\Property(property="description", type="string", example="End of module exam"),
     *          @OA\Property(property="course_id", type="integer", nullable=true, example=1),
     *          @OA\Property(property="node_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="duration_minutes", type="integer", example=60),
     *          @OA\Property(property="passing_score", type="integer", example=7),
     *          @OA\Property(property="max_attempts", type="integer", example=3),
     *          @OA\Property(property="is_active", type="boolean", example=true)
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function update(ExamUpdateRequest $request, int $id): ExamResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);;
        $dto = ExamServiceDTO::fromArray($request->validated());
        return new ExamResource($this->examService->update($dto, $id));
    }

    /**
     * @OA\Delete(
     *      path="/api/exams/{id}",
     *      tags={"Exams"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Exam",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function delete(ExamDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->examService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param ExamRestoreRequest $request
     * @param int $id
     * @return ExamResource
     * @OA\Post(
     *      path="/api/exams/{id}/restore",
     *      tags={"Exams"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Exam",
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
     *              @OA\Property(property="message", type="string", example="Exam 1 is not deleted.")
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
    public function restore(ExamRestoreRequest $request, int $id): ExamResource
    {
        $this->validateHeaders($request);

        return new ExamResource($this->examService->restore($id));
    }
}
