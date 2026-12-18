<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\Preference\PreferenceBatchServiceDTO;
use App\DTO\Service\Preference\PreferenceServiceDTO;
use App\Enums\TrainingTypes;
use App\Http\Controllers\Controller;
use App\Http\Requests\Preference\PreferenceBatchCreateRequest;
use App\Http\Requests\Preference\PreferenceCreateRequest;
use App\Http\Requests\Preference\PreferenceDeleteRequest;
use App\Http\Requests\Preference\PreferenceListRequest;
use App\Http\Requests\Preference\PreferenceShowRequest;
use App\Http\Requests\Preference\PreferenceUpdateRequest;
use App\Http\Resources\PreferenceResource;
use App\Services\Contracts\PreferenceServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Preference\PreferenceRestoreRequest;

class PreferenceController extends Controller
{
    private PreferenceServiceInterface $preferenceService;
    public function __construct(PreferenceServiceInterface $preferenceService){
        $this->preferenceService = $preferenceService;
    }

    /**
     * @OA\Get(
     *      path="/api/preferences/list",
     *      tags={"Preferences"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Preferences",
     *      @OA\Parameter(name="user_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="entity_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="training_type", in="query", required=false, @OA\Schema(type="string", enum={"commercial","technical","operations","financial","marketing","communication"})),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"name","user_id","training_type","entity_id"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="entity_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="training_type", type="string", nullable=true, example="commercial"),
     *          @OA\Property(property="extra", type="string", nullable=true, example=null)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(PreferenceListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $validated = $request->validated();
        $dto = PreferenceServiceDTO::fromArray($validated);
        return PreferenceResource::collection($this->preferenceService->list($dto));
    }

    /**
     * @OA\Get(
     *      path="/api/preferences/{id}",
     *      tags={"Preferences"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Preference",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="entity_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="training_type", type="string", nullable=true, example="commercial"),
     *          @OA\Property(property="extra", type="string", nullable=true, example=null)
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(PreferenceShowRequest $request, int $id): PreferenceResource{
        $this->validateHeaders($request);
        return new PreferenceResource($this->preferenceService->show($id));
    }

    /**
     * @OA\Post(
     *      path="/api/preferences/create",
     *      tags={"Preferences"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Preference",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"user_id"},
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="entity_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="training_type", type="string", nullable=true, enum={"commercial","technical","operations","financial","marketing","communication"}, example="commercial"),
     *          @OA\Property(property="extra", type="string", nullable=true, example=null)
     *      )),
     *      @OA\Response(response=201, description="Created", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function create(PreferenceCreateRequest $request): PreferenceResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $validated = $request->validated();
        $dto = PreferenceServiceDTO::fromArray($validated);
        return new PreferenceResource($this->preferenceService->create($dto));
    }

    /**
     * @OA\Patch(
     *      path="/api/preferences/{id}",
     *      tags={"Preferences"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Preference",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"user_id"},
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="entity_id", type="integer", nullable=true, example=null),
     *          @OA\Property(property="training_type", type="string", nullable=true, enum={"commercial","technical","operations","financial","marketing","communication"}, example="commercial"),
     *          @OA\Property(property="extra", type="string", nullable=true, example=null)
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function update(PreferenceUpdateRequest $request, int $id): PreferenceResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $validated = $request->validated();
        $dto = PreferenceServiceDTO::fromArray($validated);
        return new PreferenceResource($this->preferenceService->update($dto, $id));
    }

    /**
     * @OA\Delete(
     *      path="/api/preferences/{id}",
     *      tags={"Preferences"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Preference",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function delete(PreferenceDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->preferenceService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @OA\Get(
     *      path="/api/preferences/training-types",
     *      tags={"Preferences"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Training Types",
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="array", @OA\Items(type="string"), example={"commercial","technical","operations","financial","marketing","communication"})
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized")))
     * )
     */
    public function getTrainingTypes(Request $request): JsonResponse{
        $this->validateHeaders($request);
        return response()->json(['data' => TrainingTypes::toSelectArray()]);
    }

    /**
     * @OA\Post(
     *      path="/api/preferences/batch",
     *      tags={"Preferences"},
     *      security={{"bearerAuth":{}}},
     *      summary="Batch Create Preferences",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"user_id"},
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="training_types", type="array", @OA\Items(type="string", enum={"commercial","technical","operations","financial","marketing","communication"}), description="Required if entity_ids is not provided"),
     *          @OA\Property(property="entity_ids", type="array", @OA\Items(type="integer"), description="Required if training_types is not provided")
     *      )),
     *      @OA\Response(response=201, description="Created", @OA\JsonContent(type="array", @OA\Items(@OA\Property(property="id", type="integer", example=1)))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function createBatch(PreferenceBatchCreateRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $validated = $request->validated();
        $dto = PreferenceBatchServiceDTO::fromArray($validated);
        return PreferenceResource::collection($this->preferenceService->createBatch($dto));
    }

    /**
     * @param PreferenceRestoreRequest $request
     * @param int $id
     * @return PreferenceResource
     * @OA\Post(
     *      path="/api/preferences/{id}/restore",
     *      tags={"Preferences"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Preference",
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
     *              @OA\Property(property="message", type="string", example="Preference 1 is not deleted.")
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
    public function restore(PreferenceRestoreRequest $request, int $id): PreferenceResource
    {
        $this->validateHeaders($request);

        return new PreferenceResource($this->preferenceService->restore($id));
    }
}
