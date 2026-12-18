<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\TrailServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trail\TrailCreateRequest;
use App\Http\Requests\Trail\TrailDeleteRequest;
use App\Http\Requests\Trail\TrailListRequest;
use App\Http\Requests\Trail\TrailPublicListRequest;
use App\Http\Requests\Trail\TrailShowRequest;
use App\Http\Requests\Trail\TrailUpdateRequest;
use App\Http\Resources\TrailResource;
use App\Services\Contracts\TrailServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Trail\TrailRestoreRequest;

class TrailController extends Controller
{
    private TrailServiceInterface $trailService;
    public function __construct(TrailServiceInterface $trailService){
        $this->trailService = $trailService;
    }

    /**
     * @OA\Get(
     *      path="/api/trails/list",
     *      tags={"Trails"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Trails",
     *      description="Returns the trails of the authenticated user, public or not (Developer and Admin list every trail). The is_public parameter is not accepted here; use /api/trails/public-list to list the public trails of other users. Courses come ordered by the trail order.",
     *      @OA\Parameter(name="name", in="query", required=false, @OA\Schema(type="string", example="Sales Trail")),
     *      @OA\Parameter(name="created_by", in="query", required=false, description="Forced to the authenticated user for non Developer/Admin roles", @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"name","created_by","created_at","updated_at"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="array", @OA\Items(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="Sales Trail"),
     *              @OA\Property(property="is_public", type="boolean", example=true),
     *              @OA\Property(property="created_by", type="object"),
     *              @OA\Property(property="courses", type="array", description="Courses ordered by the trail order", @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="Sales 101"),
     *                  @OA\Property(property="price", type="number", example=99),
     *                  @OA\Property(property="workload", type="integer", example=40),
     *                  @OA\Property(property="certificate_validity_months", type="integer", nullable=true, example=12),
     *                  @OA\Property(property="course_dependency_id", type="integer", nullable=true, example=null),
     *                  @OA\Property(property="training_id", type="integer", example=1),
     *                  @OA\Property(property="created_by", type="integer", example=1),
     *                  @OA\Property(property="instructor_id", type="integer", example=1),
     *                  @OA\Property(property="supervisor_id", type="integer", example=1),
     *                  @OA\Property(property="order", type="integer", example=1, description="Position of the course inside the trail"),
     *                  @OA\Property(property="created_at", type="string", example="01/01/2026 10:00:00"),
     *                  @OA\Property(property="updated_at", type="string", example="01/01/2026 10:00:00")
     *              )),
     *              @OA\Property(property="created_at", type="string", example="01/01/2026 10:00:00"),
     *              @OA\Property(property="updated_at", type="string", example="01/01/2026 10:00:00")
     *          )),
     *          @OA\Property(property="links", type="object"),
     *          @OA\Property(property="meta", type="object")
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="The is public field is prohibited."))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(TrailListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $validated = $request->validated();
        $dto = TrailServiceDTO::fromArray($validated);

        return TrailResource::collection($this->trailService->list($dto));
    }

    /**
     * @OA\Get(
     *      path="/api/trails/public-list",
     *      tags={"Trails"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Public Trails",
     *      description="Returns the public trails of every user (is_public is forced to true and cannot be changed). Unlike /api/trails/list, trails created by other users are included. Courses come ordered by the trail order.",
     *      @OA\Parameter(name="name", in="query", required=false, @OA\Schema(type="string", example="Sales Trail")),
     *      @OA\Parameter(name="created_by", in="query", required=false, description="Filter by author. Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="perPage", in="query", required=false, description="Positive integer or all", @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"name","created_by","created_at","updated_at"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="array", @OA\Items(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="Sales Trail"),
     *              @OA\Property(property="is_public", type="boolean", example=true),
     *              @OA\Property(property="created_by", type="object"),
     *              @OA\Property(property="courses", type="array", description="Courses ordered by the trail order", @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="Sales 101"),
     *                  @OA\Property(property="price", type="number", example=99),
     *                  @OA\Property(property="workload", type="integer", example=40),
     *                  @OA\Property(property="certificate_validity_months", type="integer", nullable=true, example=12),
     *                  @OA\Property(property="course_dependency_id", type="integer", nullable=true, example=null),
     *                  @OA\Property(property="training_id", type="integer", example=1),
     *                  @OA\Property(property="created_by", type="integer", example=1),
     *                  @OA\Property(property="instructor_id", type="integer", example=1),
     *                  @OA\Property(property="supervisor_id", type="integer", example=1),
     *                  @OA\Property(property="order", type="integer", example=1, description="Position of the course inside the trail"),
     *                  @OA\Property(property="created_at", type="string", example="01/01/2026 10:00:00"),
     *                  @OA\Property(property="updated_at", type="string", example="01/01/2026 10:00:00")
     *              )),
     *              @OA\Property(property="created_at", type="string", example="01/01/2026 10:00:00"),
     *              @OA\Property(property="updated_at", type="string", example="01/01/2026 10:00:00")
     *          )),
     *          @OA\Property(property="links", type="object"),
     *          @OA\Property(property="meta", type="object")
     *      )),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function publicList(TrailPublicListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $validated = $request->validated();
        $dto = TrailServiceDTO::fromArray($validated);

        return TrailResource::collection($this->trailService->list($dto));
    }


    /**
     * @OA\Get(
     *      path="/api/trails/{id}",
     *      tags={"Trails"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Trail",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="name", type="string", example="Sales Trail"),
     *          @OA\Property(property="is_public", type="boolean", example=true),
     *          @OA\Property(property="created_by", type="object"),
     *          @OA\Property(property="courses", type="array", description="Courses ordered by the trail order", @OA\Items(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="Sales 101"),
     *              @OA\Property(property="order", type="integer", example=1, description="Position of the course inside the trail")
     *          ))
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(TrailShowRequest $request, int $id): TrailResource{
        $this->validateHeaders($request);
        return new TrailResource($this->trailService->show($id));
    }

    /**
     * @OA\Post(
     *      path="/api/trails/create",
     *      tags={"Trails"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Trail",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"name","created_by"},
     *          @OA\Property(property="name", type="string", example="Sales Trail"),
     *          @OA\Property(property="created_by", type="integer", example=1),
     *          @OA\Property(property="courses", type="array", @OA\Items(
     *              @OA\Property(property="course_id", type="integer", example=1),
     *              @OA\Property(property="order", type="integer", example=1)
     *          ))
     *      )),
     *      @OA\Response(response=201, description="Created", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function create(TrailCreateRequest $request): TrailResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();
        $dto = TrailServiceDTO::fromArray($validated);

        return new TrailResource($this->trailService->create($dto));
    }

    /**
     * @OA\Patch(
     *      path="/api/trails/{id}",
     *      tags={"Trails"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Trail",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          @OA\Property(property="name", type="string", example="Sales Trail"),
     *          @OA\Property(property="created_by", type="integer", example=1),
     *          @OA\Property(property="courses", type="array", @OA\Items(
     *              @OA\Property(property="course_id", type="integer", example=1),
     *              @OA\Property(property="order", type="integer", example=1)
     *          ))
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function update(TrailUpdateRequest $request, int $id): TrailResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $validated = $request->validated();
        $dto = TrailServiceDTO::fromArray($validated);
        return new TrailResource($this->trailService->update($dto, $id));
    }

    /**
     * @OA\Delete(
     *      path="/api/trails/{id}",
     *      tags={"Trails"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Trail",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function delete(TrailDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->trailService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param TrailRestoreRequest $request
     * @param int $id
     * @return TrailResource
     * @OA\Post(
     *      path="/api/trails/{id}/restore",
     *      tags={"Trails"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Trail",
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
     *              @OA\Property(property="message", type="string", example="Trail 1 is not deleted.")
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
    public function restore(TrailRestoreRequest $request, int $id): TrailResource
    {
        $this->validateHeaders($request);

        return new TrailResource($this->trailService->restore($id));
    }
}
