<?php

namespace App\Http\Controllers\Implementation\Exam;

use App\DTO\Service\Exam\ExamQuestionServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExamQuestion\ExamQuestionCreateRequest;
use App\Http\Requests\ExamQuestion\ExamQuestionDeleteRequest;
use App\Http\Requests\ExamQuestion\ExamQuestionListRequest;
use App\Http\Requests\ExamQuestion\ExamQuestionShowRequest;
use App\Http\Requests\ExamQuestion\ExamQuestionUpdateRequest;
use App\Http\Resources\ExamQuestionResource;
use App\Services\Contracts\Exam\ExamQuestionServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\ExamQuestion\ExamQuestionRestoreRequest;

class ExamQuestionController extends Controller
{
    private ExamQuestionServiceInterface $examQuestionService;
    public function __construct(ExamQuestionServiceInterface $examQuestionService){
        $this->examQuestionService = $examQuestionService;
    }

    /**
     * @OA\Get(
     *      path="/api/exam-questions/list",
     *      tags={"Exam Questions"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Exam Questions",
     *      @OA\Parameter(name="exam_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="question", in="query", required=false, @OA\Schema(type="string")),
     *      @OA\Parameter(name="question_type", in="query", required=false, @OA\Schema(type="string", enum={"multiple_choice","simple_choice"})),
     *      @OA\Parameter(name="correct_answer", in="query", required=false, @OA\Schema(type="string")),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"exam_id","question_type","correct_answer","score"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="exam_id", type="integer", example=1),
     *          @OA\Property(property="question", type="string", example="What is 2+2?"),
     *          @OA\Property(property="question_type", type="string", example="multiple_choice"),
     *          @OA\Property(property="options", type="string", nullable=true, example="option_a|option_b"),
     *          @OA\Property(property="correct_answer", type="string", example="b"),
     *          @OA\Property(property="score", type="integer", example=1)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(ExamQuestionListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = ExamQuestionServiceDTO::fromArray($request->validated());
        return ExamQuestionResource::collection($this->examQuestionService->list($dto));
    }

    /**
     * @OA\Get(
     *      path="/api/exam-questions/{id}",
     *      tags={"Exam Questions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Exam Question",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="exam_id", type="integer", example=1),
     *          @OA\Property(property="question", type="string", example="What is 2+2?"),
     *          @OA\Property(property="question_type", type="string", example="multiple_choice"),
     *          @OA\Property(property="options", type="string", nullable=true, example="option_a|option_b"),
     *          @OA\Property(property="correct_answer", type="string", example="b"),
     *          @OA\Property(property="score", type="integer", example=1)
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(ExamQuestionShowRequest $request, int $id): ExamQuestionResource{
        $this->validateHeaders($request);
        return new ExamQuestionResource($this->examQuestionService->show($id));
    }

    /**
     * @OA\Post(
     *      path="/api/exam-questions/create",
     *      tags={"Exam Questions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Exam Question",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"exam_id","question","question_type","correct_answer","score"},
     *          @OA\Property(property="exam_id", type="integer", example=1),
     *          @OA\Property(property="question", type="string", example="What is 2+2?"),
     *          @OA\Property(property="question_type", type="string", enum={"multiple_choice","simple_choice"}, example="multiple_choice"),
     *          @OA\Property(property="options", type="string", nullable=true, example="option_a|option_b"),
     *          @OA\Property(property="correct_answer", type="string", example="b"),
     *          @OA\Property(property="score", type="integer", example=1)
     *      )),
     *      @OA\Response(response=201, description="Created", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function create(ExamQuestionCreateRequest $request): ExamQuestionResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = ExamQuestionServiceDTO::fromArray($request->validated());
        return new ExamQuestionResource($this->examQuestionService->create($dto));
    }

    /**
     * @OA\Patch(
     *      path="/api/exam-questions/{id}",
     *      tags={"Exam Questions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Exam Question",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"exam_id","question","question_type","correct_answer","score"},
     *          @OA\Property(property="exam_id", type="integer", example=1),
     *          @OA\Property(property="question", type="string", example="What is 2+2?"),
     *          @OA\Property(property="question_type", type="string", enum={"multiple_choice","simple_choice"}, example="multiple_choice"),
     *          @OA\Property(property="options", type="string", nullable=true, example="option_a|option_b"),
     *          @OA\Property(property="correct_answer", type="string", example="b"),
     *          @OA\Property(property="score", type="integer", example=1)
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function update(ExamQuestionUpdateRequest $request, int $id): ExamQuestionResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = ExamQuestionServiceDTO::fromArray($request->validated());
        return new ExamQuestionResource($this->examQuestionService->update($dto, $id));
    }

    /**
     * @OA\Delete(
     *      path="/api/exam-questions/{id}",
     *      tags={"Exam Questions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Exam Question",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function delete(ExamQuestionDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->examQuestionService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param ExamQuestionRestoreRequest $request
     * @param int $id
     * @return ExamQuestionResource
     * @OA\Post(
     *      path="/api/exam-questions/{id}/restore",
     *      tags={"Exam Questions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore ExamQuestion",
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
     *              @OA\Property(property="message", type="string", example="ExamQuestion 1 is not deleted.")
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
    public function restore(ExamQuestionRestoreRequest $request, int $id): ExamQuestionResource
    {
        $this->validateHeaders($request);

        return new ExamQuestionResource($this->examQuestionService->restore($id));
    }
}
