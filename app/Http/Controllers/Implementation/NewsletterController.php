<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\NewsletterServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Newsletter\NewsletterCreateRequest;
use App\Http\Requests\Newsletter\NewsletterDeleteRequest;
use App\Http\Requests\Newsletter\NewsletterListRequest;
use App\Http\Requests\Newsletter\NewsletterShowRequest;
use App\Http\Requests\Newsletter\NewsletterUpdateRequest;
use App\Http\Resources\NewsletterResource;
use App\Services\Contracts\NewsletterServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Newsletter\NewsletterRestoreRequest;

class NewsletterController extends Controller
{
    private NewsletterServiceInterface $newsletterService;

    public function __construct(NewsletterServiceInterface $newsletterService){
        $this->newsletterService = $newsletterService;
    }

    /**
     * @param NewsletterListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get(
     *      path="/api/newsletters/list",
     *      tags={"Newsletters"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Newsletters",
     *      @OA\Parameter(
     *          name="title",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="Newsletter Title")
     *      ),
     *      @OA\Parameter(
     *          name="status",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="active")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="title", type="string", example="Newsletter Title"),
     *                  @OA\Property(property="content", type="string", example="Newsletter content here"),
     *                  @OA\Property(property="status", type="string", example="active"),
     *                  @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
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
     * )
     */
    public function list(NewsletterListRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);
        $validated = $request->validated();
        $dto = NewsletterServiceDTO::fromArray($validated);
        return NewsletterResource::collection($this->newsletterService->list($dto));
    }

    /**
     * @param NewsletterListRequest $request
     * @param int $id
     * @return NewsletterResource
     * @OA\Get(
     *      path="/api/newsletters/{id}",
     *      tags={"Newsletters"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Newsletter",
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
     *              @OA\Property(property="title", type="string", example="Newsletter Title"),
     *              @OA\Property(property="content", type="string", example="Newsletter content here"),
     *              @OA\Property(property="status", type="string", example="active"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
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
    public function show(NewsletterShowRequest $request, int $id): NewsletterResource
    {
        $this->validateHeaders($request);
        return new NewsletterResource($this->newsletterService->show($id));
    }

    /**
     * @param NewsletterCreateRequest $request
     * @return NewsletterResource
     * @OA\Post(
     *      path="/api/newsletters/create",
     *      tags={"Newsletters"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Newsletter",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  required={"user_id", "title", "content"},
     *                  @OA\Property(property="user_id", type="integer", example=1),
     *                  @OA\Property(property="title", type="string", example="Newsletter Title"),
     *                  @OA\Property(property="content", type="string", example="Newsletter content here"),
     *                  @OA\Property(property="media_path", type="string", format="binary", description="jpeg, png, jpg, svg ou pdf (max 2MB)")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="title", type="string", example="Newsletter Title"),
     *              @OA\Property(property="content", type="string", example="Newsletter content here"),
     *              @OA\Property(property="status", type="string", example="active"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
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
     * )
     */
    public function create(NewsletterCreateRequest $request): NewsletterResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = NewsletterServiceDTO::fromArray($request->validated());
        return new NewsletterResource($this->newsletterService->create($dto));
    }

    /**
     * @param NewsletterUpdateRequest $request
     * @param int $id
     * @return NewsletterResource
     * @OA\Patch(
     *      path="/api/newsletters/{id}",
     *      tags={"Newsletters"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Newsletter",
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
     *                  @OA\Property(property="user_id", type="integer", example=1),
     *                  @OA\Property(property="title", type="string", example="Newsletter Title"),
     *                  @OA\Property(property="content", type="string", example="Newsletter content here"),
     *                  @OA\Property(property="remove_media", type="boolean", description="true removes the current media (blob deleted; column cleared by the Azure webhook). The media is only set through the upload flow.", example=false)
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="title", type="string", example="Newsletter Title"),
     *              @OA\Property(property="content", type="string", example="Newsletter content here"),
     *              @OA\Property(property="status", type="string", example="active"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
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
     * )
     */
    public function update(NewsletterUpdateRequest $request, int $id): NewsletterResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = NewsletterServiceDTO::fromArray($request->validated());
        return new NewsletterResource($this->newsletterService->update($dto, $id));
    }

    /**
     * @param NewsletterListRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/newsletters/{id}",
     *      tags={"Newsletters"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Newsletter",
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
    public function delete(NewsletterDeleteRequest $request, int $id): JsonResponse
    {
        $this->validateHeaders($request);
        $this->newsletterService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param NewsletterRestoreRequest $request
     * @param int $id
     * @return NewsletterResource
     * @OA\Post(
     *      path="/api/newsletters/{id}/restore",
     *      tags={"Newsletters"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Newsletter",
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
     *              @OA\Property(property="message", type="string", example="Newsletter 1 is not deleted.")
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
    public function restore(NewsletterRestoreRequest $request, int $id): NewsletterResource
    {
        $this->validateHeaders($request);

        return new NewsletterResource($this->newsletterService->restore($id));
    }
}
