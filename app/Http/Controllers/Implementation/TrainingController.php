<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\TrainingServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\TrainingCreateRequest;
use App\Http\Requests\Training\TrainingDeleteRequest;
use App\Http\Requests\Training\TrainingListRequest;
use App\Http\Requests\Training\TrainingShowRequest;
use App\Http\Requests\Training\TrainingUpdateRequest;
use App\Http\Resources\TrainingResource;
use App\Services\Contracts\TrainingServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Training\TrainingRestoreRequest;

class TrainingController extends Controller
{
    private TrainingServiceInterface $trainingService;
    public function __construct(TrainingServiceInterface $trainingService){
        $this->trainingService = $trainingService;
    }

    /**
     * @param TrainingListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *      path="/api/trainings/list",
     *      tags={"Trainings"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Trainings",
     *      @OA\Parameter(
     *          name="name",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="TrainingName")
     *      ),
     *      @OA\Parameter(
     *          name="entity_id",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="training_type",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="technical")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="TrainingName"),
     *                  @OA\Property(
     *                      property="entity",
     *                      type="object",
     *                      @OA\Property(property="id", type="integer", example=1),
     *                      @OA\Property(property="name", type="string", example="EntityName"),
     *                      @OA\Property(property="logo", type="string", example="path/to/logo"),
     *                      @OA\Property(property="created_at", type="string", example="01/01/1970")
     *                  ),
     *                  @OA\Property(property="training_type", type="string", example="technical")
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
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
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
    public function list(TrainingListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $validated = $request->validated();

        $dto = TrainingServiceDTO::fromArray($validated);

        return TrainingResource::collection($this->trainingService->list($dto));
    }

    /**
     * @param TrainingListRequest $request
     * @param $id
     * @return TrainingResource
     * @OA\Get (
     *      path="/api/trainings/{id}",
     *      tags={"Trainings"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Training",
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
     *              @OA\Property(property="name", type="string", example="TrainingName"),
     *              @OA\Property(
     *                  property="entity",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="EntityName"),
     *                  @OA\Property(property="logo", type="string", example="path/to/logo"),
     *                  @OA\Property(property="created_at", type="string", example="01/01/1970")
     *              ),
     *              @OA\Property(property="training_type", type="string", example="technical")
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
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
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
    public function show(TrainingShowRequest $request, $id): TrainingResource{
        $this->validateHeaders($request);
        return new TrainingResource($this->trainingService->show($id));
    }

    /**
     * @param TrainingCreateRequest $request
     * @return TrainingResource
     * @OA\Post (
     *      path="/api/trainings/create",
     *      tags={"Trainings"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Training",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name", "training_type"},
     *              @OA\Property(property="name", type="string", example="TrainingName"),
     *              @OA\Property(property="entity_id", type="integer", example=1),
     *              @OA\Property(property="training_type", type="string", example="technical")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="TrainingName"),
     *              @OA\Property(
     *                  property="entity",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="EntityName"),
     *                  @OA\Property(property="logo", type="string", example="path/to/logo"),
     *                  @OA\Property(property="created_at", type="string", example="01/01/1970")
     *              ),
     *              @OA\Property(property="training_type", type="string", example="technical")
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
     *          response=422,
     *          description="Validation Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Validation failed")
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
    public function create(TrainingCreateRequest $request): TrainingResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();
        $dto = TrainingServiceDTO::fromArray($validated);

        return new TrainingResource($this->trainingService->create($dto));
    }

    /**
     * @param TrainingUpdateRequest $request
     * @param $id
     * @return TrainingResource
     * @OA\Patch (
     *      path="/api/trainings/{id}",
     *      tags={"Trainings"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Training",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="name", type="string", example="TrainingName"),
     *              @OA\Property(property="entity_id", type="integer", example=1),
     *              @OA\Property(property="training_type", type="string", example="technical")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="TrainingName"),
     *              @OA\Property(
     *                  property="entity",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="EntityName"),
     *                  @OA\Property(property="logo", type="string", example="path/to/logo"),
     *                  @OA\Property(property="created_at", type="string", example="01/01/1970")
     *              ),
     *              @OA\Property(property="training_type", type="string", example="technical")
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
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
     *          )
     *      ),
     *      @OA\Response(
     *          response=422,
     *          description="Validation Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Validation failed")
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
    public function update(TrainingUpdateRequest $request, $id): TrainingResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = TrainingServiceDTO::fromArray($validated);

        return new TrainingResource($this->trainingService->update($dto, $id));
    }

    /**
     * @param TrainingListRequest $request
     * @param $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/trainings/{id}",
     *      tags={"Trainings"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Training",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=204,
     *          description="No Content"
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
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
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
    public function delete(TrainingDeleteRequest $request, $id): JsonResponse{
        $this->validateHeaders($request);
        $this->trainingService->delete($id);
        return response()->json('Delete Success', 204);
    }

    /**
     * @param TrainingRestoreRequest $request
     * @param int $id
     * @return TrainingResource
     * @OA\Post(
     *      path="/api/trainings/{id}/restore",
     *      tags={"Trainings"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Training",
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
     *              @OA\Property(property="message", type="string", example="Training 1 is not deleted.")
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
    public function restore(TrainingRestoreRequest $request, int $id): TrainingResource
    {
        $this->validateHeaders($request);

        return new TrainingResource($this->trainingService->restore($id));
    }
}
