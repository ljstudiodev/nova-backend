<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\LessonServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lesson\LessonCreateRequest;
use App\Http\Requests\Lesson\LessonDeleteRequest;
use App\Http\Requests\Lesson\LessonListRequest;
use App\Http\Requests\Lesson\LessonShowRequest;
use App\Http\Requests\Lesson\LessonUpdateRequest;
use App\Http\Resources\LessonResource;
use App\Services\Contracts\LessonServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Lesson\LessonRestoreRequest;

class LessonController extends Controller
{
    private LessonServiceInterface $lessonService;
    public function __construct(LessonServiceInterface $lessonService){
        $this->lessonService = $lessonService;
    }

    /**
     * @param LessonListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *      path="/api/lessons/list",
     *      tags={"Lessons"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Lessons",
     *      @OA\Parameter(
     *          name="name",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="LessonName")
     *      ),
     *      @OA\Parameter(
     *          name="node_id",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="1")
     *      ),
     *      @OA\Parameter(
     *          name="is_optional",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="boolean", example=true)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="LessonName"),
     *                  @OA\Property(property="video_path", type="string", nullable=true, example="/blobServices/default/containers/uploads/blobs/lessons/1/video_2026-01-01-10-00-00.mp4"),
     *                  @OA\Property(property="is_optional", type="boolean", example=true),
     *                  @OA\Property(
     *                      property="attachments",
     *                      type="array",
     *                      @OA\Items(type="string"),
     *                      example={"file1.pdf", "file2.pdf"}
     *                  )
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
    public function list(LessonListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $validated = $request->validated();

        $dto = LessonServiceDTO::fromArray($validated);
        return LessonResource::collection($this->lessonService->list($dto));
    }

    /**
     * @param LessonListRequest $request
     * @param $id
     * @return LessonResource
     * @OA\Get (
     *      path="/api/lessons/{id}",
     *      tags={"Lessons"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Lesson",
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
     *              @OA\Property(property="name", type="string", example="LessonName"),
     *              @OA\Property(property="video_path", type="string", nullable=true, example="/blobServices/default/containers/uploads/blobs/lessons/1/video_2026-01-01-10-00-00.mp4"),
     *              @OA\Property(property="is_optional", type="boolean", example=true),
     *              @OA\Property(
     *                  property="attachments",
     *                  type="array",
     *                  @OA\Items(type="string"),
     *                  example={"file1.pdf", "file2.pdf"}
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
    public function show(LessonShowRequest $request, $id): LessonResource{
        $this->validateHeaders($request);
        $dto = LessonServiceDTO::fromArray($request->validated());
        return new LessonResource($this->lessonService->show($dto, $id));
    }

    /**
     * @param LessonCreateRequest $request
     * @return LessonResource
     * @OA\Post (
     *      path="/api/lessons/create",
     *      tags={"Lessons"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Lesson",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  type="object",
     *                  required={"name", "node_id"},
     *                  @OA\Property(property="name", type="string", example="LessonName"),
     *                  @OA\Property(property="node_id", type="string", example="1"),
     *                  @OA\Property(property="is_optional", type="boolean", example=true),
     *                  @OA\Property(
     *                      property="attachments[]",
     *                      type="array",
     *                      @OA\Items(type="string", format="binary")
     *                  )
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="LessonName"),
     *              @OA\Property(property="video_path", type="string", nullable=true, example="/blobServices/default/containers/uploads/blobs/lessons/1/video_2026-01-01-10-00-00.mp4"),
     *              @OA\Property(property="is_optional", type="boolean", example=true),
     *              @OA\Property(
     *                  property="attachments",
     *                  type="array",
     *                  @OA\Items(type="string"),
     *                  example={"file1.pdf", "file2.pdf"}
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
    public function create(LessonCreateRequest $request): LessonResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = LessonServiceDTO::fromArray($validated);

        return new LessonResource($this->lessonService->create($dto));
    }

    /**
     * @param LessonUpdateRequest $request
     * @param $id
     * @return LessonResource
     * @OA\Post (
     *      path="/api/lessons/{id}",
     *      tags={"Lessons"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Lesson",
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
     *                  @OA\Property(property="name", type="string", example="LessonName"),
     *                  @OA\Property(property="node_id", type="string", example="1"),
     *                  @OA\Property(property="remove_thumbnail", type="boolean", description="true removes the current thumbnail (blob deleted; column cleared by the Azure webhook)", example=false),
     *                  @OA\Property(property="remove_video", type="boolean", description="true removes the current video (blob deleted; column cleared by the Azure webhook)", example=false),
     *                  @OA\Property(property="attachment_to_delete_ids[]", type="array", nullable=true, description="Ids of this lesson's attachments to delete (blob deleted; the attachment row is removed by the Azure webhook)", @OA\Items(type="integer"), example={1, 2}),
     *                  @OA\Property(property="is_optional", type="boolean", example=true),
     *                  @OA\Property(
     *                      property="attachments[]",
     *                      type="array",
     *                      @OA\Items(type="string", format="binary")
     *                  )
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="LessonName"),
     *              @OA\Property(property="video_path", type="string", nullable=true, example="/blobServices/default/containers/uploads/blobs/lessons/1/video_2026-01-01-10-00-00.mp4"),
     *              @OA\Property(property="is_optional", type="boolean", example=true),
     *              @OA\Property(
     *                  property="attachments",
     *                  type="array",
     *                  @OA\Items(type="string"),
     *                  example={"file1.pdf", "file2.pdf"}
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
    public function update(LessonUpdateRequest $request, $id): LessonResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = LessonServiceDTO::fromArray($validated);
        return new LessonResource($this->lessonService->update($dto, $id));
    }

    /**
     * @param LessonListRequest $request
     * @param $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/lessons/{id}",
     *      tags={"Lessons"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Lesson",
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
    public function delete(LessonDeleteRequest $request, $id): JsonResponse{
        $this->validateHeaders($request);
        $this->lessonService->delete($id);
        return response()->json(null, 204);
    }

    /**
     * @param LessonRestoreRequest $request
     * @param int $id
     * @return LessonResource
     * @OA\Post(
     *      path="/api/lessons/{id}/restore",
     *      tags={"Lessons"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Lesson",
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
     *              @OA\Property(property="message", type="string", example="Lesson 1 is not deleted.")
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
    public function restore(LessonRestoreRequest $request, int $id): LessonResource
    {
        $this->validateHeaders($request);

        return new LessonResource($this->lessonService->restore($id));
    }
}
