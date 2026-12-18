<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\EntityServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entity\EntityCreateRequest;
use App\Http\Requests\Entity\EntityDeleteRequest;
use App\Http\Requests\Entity\EntityListRequest;
use App\Http\Requests\Entity\EntityPublicListRequest;
use App\Http\Requests\Entity\EntityShowRequest;
use App\Http\Requests\Entity\EntityUpdateRequest;
use App\Http\Requests\Entity\EntityUploadRequest;
use App\Http\Resources\EntityResource;
use App\Http\Resources\Nested\EntityNestedResource;
use App\Services\Contracts\EntityServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Entity\EntityRestoreRequest;

class EntityController extends Controller
{
    private EntityServiceInterface $entityService;

    public function __construct(EntityServiceInterface $entityService){
        $this->entityService = $entityService;
    }

    /**
     * @param EntityListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *     path="/api/entities/list",
     *     tags={"Entities"},
     *     security={{"bearerAuth":{}}},
     *     summary="List Entities",
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", example="EntityName")
     *     ),
     *     @OA\Parameter(
     *         name="dominant_color",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", example="#FF5733")
     *     ),
     *     @OA\Parameter(
     *         name="secondary_color",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", example="#3498DB")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="EntityName"),
     *                 @OA\Property(property="logo", type="string", example="path/filename"),
     *                 @OA\Property(property="dominant_color", type="string", example="#FF5733"),
     *                 @OA\Property(property="secondary_color", type="string", example="#3498DB")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad Request",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Malformed Request")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="User Unauthorized")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Forbidden Access")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Not Found",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Not Found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Internal Server Error")
     *         )
     *     )
     * )
     */
    public function list(EntityListRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);
        $dto = EntityServiceDTO::fromArray($request->validated());
        return EntityResource::collection($this->entityService->list($dto));
    }

    /**
     * @param EntityPublicListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *     path="/api/public/entities/list",
     *     tags={"Entities"},
     *     summary="List Entities (public, no authentication)",
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", example="EntityName")
     *     ),
     *     @OA\Parameter(
     *         name="perPage",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", example="10")
     *     ),
     *     @OA\Parameter(
     *         name="orderColumn",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", enum={"name","created_at","updated_at"})
     *     ),
     *     @OA\Parameter(
     *         name="orderDirection",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", enum={"ASC","DESC"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="EntityName"),
     *                 @OA\Property(property="logo", type="string", example="path/filename"),
     *                 @OA\Property(property="dominant_color", type="string", example="#FF5733"),
     *                 @OA\Property(property="secondary_color", type="string", example="#3498DB")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad Request",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Malformed Request")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Internal Server Error")
     *         )
     *     )
     * )
     */
    public function publicList(EntityPublicListRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);
        $dto = EntityServiceDTO::fromArray($request->validated());
        return EntityNestedResource::collection($this->entityService->list($dto));
    }

    /**
     * @param EntityListRequest $request
     * @param int $id
     * @return EntityResource
     * @OA\Get (
     *      path="/api/entities/{id}",
     *      tags={"Entities"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Entity",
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
     *              @OA\Property(property="name", type="string", example="EntityName"),
     *              @OA\Property(property="logo", type="string", example="path/filename"),
     *              @OA\Property(property="dominant_color", type="string", example="#FF5733"),
     *              @OA\Property(property="secondary_color", type="string", example="#3498DB")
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
     * )
     */
    public function show(EntityShowRequest $request, int $id): EntityResource
    {
        $this->validateHeaders($request);
        return new EntityResource($this->entityService->show($id));
    }

    /**
     * @param EntityCreateRequest $request
     * @return EntityResource
     * @OA\Post (
     *      path="/api/entities/create",
     *      tags={"Entities"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Entity",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  type="object",
     *                  required={"name", "logo", "dominant_color", "secondary_color"},
     *                  @OA\Property(property="name", type="string", example="EntityName"),
     *                  @OA\Property(property="logo", type="string", format="binary"),
     *                  @OA\Property(property="dominant_color", type="string", example="#FF5733"),
     *                  @OA\Property(property="secondary_color", type="string", example="#3498DB")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="EntityName"),
     *              @OA\Property(property="logo", type="string", example="path/filename"),
     *              @OA\Property(property="dominant_color", type="string", example="#FF5733"),
     *              @OA\Property(property="secondary_color", type="string", example="#3498DB")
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
    public function create(EntityCreateRequest $request): EntityResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = EntityServiceDTO::fromArray($request->validated());

        return new EntityResource($this->entityService->create($dto));
    }

    /**
     * @param EntityUpdateRequest $request
     * @param int $id
     * @return EntityResource
     * @OA\Post (
     *      path="/api/entities/{id}",
     *      tags={"Entities"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Entity",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  type="object",
     *                  @OA\Property(property="name", type="string", example="EntityName"),
     *                  @OA\Property(property="remove_logo", type="boolean", description="true removes the current logo (the blob is deleted and the column is cleared by the Azure webhook). The logo is only set through the upload flow.", example=false),
     *                  @OA\Property(property="dominant_color", type="string", example="#FF5733"),
     *                  @OA\Property(property="secondary_color", type="string", example="#3498DB")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="EntityName"),
     *              @OA\Property(property="logo", type="string", example="path/filename"),
     *              @OA\Property(property="dominant_color", type="string", example="#FF5733"),
     *              @OA\Property(property="secondary_color", type="string", example="#3498DB")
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
    public function update(EntityUpdateRequest $request, int $id): EntityResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = EntityServiceDTO::fromArray($request->validated());

        return new EntityResource($this->entityService->update($dto, $id));
    }

    /**
     * @param EntityListRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/entities/{id}",
     *      tags={"Entities"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Entity",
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
     * )
     */
    public function delete(EntityDeleteRequest $request, int $id): JsonResponse
    {
        $this->validateHeaders($request);
        $this->entityService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param EntityRestoreRequest $request
     * @param int $id
     * @return EntityResource
     * @OA\Post(
     *      path="/api/entities/{id}/restore",
     *      tags={"Entities"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Entity",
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
     *              @OA\Property(property="message", type="string", example="Entity 1 is not deleted.")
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
    public function restore(EntityRestoreRequest $request, int $id): EntityResource
    {
        $this->validateHeaders($request);

        return new EntityResource($this->entityService->restore($id));
    }
}
