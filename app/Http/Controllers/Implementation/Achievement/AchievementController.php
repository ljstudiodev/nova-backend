<?php

namespace App\Http\Controllers\Implementation\Achievement;

use App\DTO\Service\Achievement\AchievementServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Achievement\AchievementCreateRequest;
use App\Http\Requests\Achievement\AchievementDeleteRequest;
use App\Http\Requests\Achievement\AchievementListRequest;
use App\Http\Requests\Achievement\AchievementShowRequest;
use App\Http\Requests\Achievement\AchievementUpdateRequest;
use App\Http\Requests\Achievement\AchievementUpdateSeentAtRequest;
use App\Http\Requests\User\UserAchievementProgressRequest;
use App\Http\Resources\UserAchievementProgressResource;
use App\Http\Resources\AchievementResource;
use App\Services\Contracts\Achievement\AchievementServiceInterface;
use App\Services\Implementation\Achievement\AchievementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Achievement\AchievementRestoreRequest;

class AchievementController extends Controller
{
    private AchievementServiceInterface $achievementService;
    public function __construct(AchievementService $achievementService)
    {
        $this->achievementService = $achievementService;
    }

    /**
     * @OA\Get (
     *      path="/api/achievements/list",
     *      tags={"Achievements"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Achievements (catalog)",
     *      description="Catalog of achievements. It does not depend on who is asking, so it never carries seen_at or earned_at: to know which ones the user earned, cross the ids with achievements returned by GET /api/users/{id}; the progress towards the next levels comes from GET /api/user-achievements/progress. Use is_active=1 and perPage=all for the full active catalog.",
     *      @OA\Parameter(name="name", in="query", required=false, @OA\Schema(type="string", example="First")),
     *      @OA\Parameter(name="created_by", in="query", required=false, description="Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="family_key", in="query", required=false, @OA\Schema(type="string", example="onboarding")),
     *      @OA\Parameter(name="level", in="query", required=false, description="Value or array of values", @OA\Schema(type="string", enum={"bronze","silver","gold","platinum"})),
     *      @OA\Parameter(name="icon_key", in="query", required=false, description="Value or array of values", @OA\Schema(type="string", enum={"medal","trophy","crown","star","fire","lightning","graduation_cap","book_open","rocket","target","diamond","shield_star","compass","flag","sparkle","lightbulb","seal","certificate","puzzle_piece","heart","mountains","feather","sun","check_circle"})),
     *      @OA\Parameter(name="background_color", in="query", required=false, description="Value or array of values", @OA\Schema(type="string", enum={"#b91c1c","#c2410c","#b45309","#ca8a04","#4d7c0f","#15803d","#0f766e","#0e7490","#0369a1","#1d4ed8","#6d28d9","#a21caf","#be185d","#be123c","#3f3f46","#ffffff"})),
     *      @OA\Parameter(name="is_active", in="query", required=false, description="Send 1 to list only active achievements. Only a truthy value filters; 0 is ignored", @OA\Schema(type="boolean", example=true)),
     *      @OA\Parameter(name="perPage", in="query", required=false, description="Positive integer (default 10) or all for no pagination", @OA\Schema(type="string", example="all")),
     *      @OA\Parameter(name="created_at[]", in="query", required=false, description="Creation date range [start, end]", @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date"))),
     *      @OA\Parameter(name="updated_at[]", in="query", required=false, description="Update date range [start, end]", @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date"))),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"name","family_key","level","icon_key","background_color","is_active","created_at","updated_at"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="array", @OA\Items(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="First Course"),
     *              @OA\Property(property="createdBy", type="object", description="Author (UserNestedResource)"),
     *              @OA\Property(property="family_key", type="string", nullable=true, example="onboarding"),
     *              @OA\Property(property="level", type="string", enum={"bronze","silver","gold","platinum"}, example="gold"),
     *              @OA\Property(property="icon_key", type="string", enum={"medal","trophy","crown","star","fire","lightning","graduation_cap","book_open","rocket","target","diamond","shield_star","compass","flag","sparkle","lightbulb","seal","certificate","puzzle_piece","heart","mountains","feather","sun","check_circle"}, example="trophy"),
     *              @OA\Property(property="background_color", type="string", enum={"#b91c1c","#c2410c","#b45309","#ca8a04","#4d7c0f","#15803d","#0f766e","#0e7490","#0369a1","#1d4ed8","#6d28d9","#a21caf","#be185d","#be123c","#3f3f46","#ffffff"}, example="#b91c1c"),
     *              @OA\Property(property="is_active", type="boolean", example=true),
     *              @OA\Property(property="description", type="string", nullable=true, example="Completed the first course"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2026-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2026-01-01T00:00:00Z")
     *          )),
     *          @OA\Property(property="links", type="object", description="Only when paginated"),
     *          @OA\Property(property="meta", type="object", description="Only when paginated")
     *      )),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(AchievementListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = AchievementServiceDTO::fromArray($request->validated());
        return AchievementResource::collection($this->achievementService->list($dto));
    }

    /**
     * @OA\Get (
     *      path="/api/achievements/{id}",
     *      tags={"Achievements"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Achievement",
     *      description="Returns the achievement without user-specific fields (seen_at and earned_at).",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="First Course"),
     *              @OA\Property(property="createdBy", type="object", description="Author (UserNestedResource)"),
     *              @OA\Property(property="family_key", type="string", nullable=true, example="onboarding"),
     *              @OA\Property(property="level", type="string", enum={"bronze","silver","gold","platinum"}, example="gold"),
     *              @OA\Property(property="icon_key", type="string", enum={"medal","trophy","crown","star","fire","lightning","graduation_cap","book_open","rocket","target","diamond","shield_star","compass","flag","sparkle","lightbulb","seal","certificate","puzzle_piece","heart","mountains","feather","sun","check_circle"}, example="trophy"),
     *              @OA\Property(property="background_color", type="string", enum={"#b91c1c","#c2410c","#b45309","#ca8a04","#4d7c0f","#15803d","#0f766e","#0e7490","#0369a1","#1d4ed8","#6d28d9","#a21caf","#be185d","#be123c","#3f3f46","#ffffff"}, example="#b91c1c"),
     *              @OA\Property(property="is_active", type="boolean", example=true),
     *              @OA\Property(property="description", type="string", nullable=true, example="Completed the first course"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2026-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2026-01-01T00:00:00Z")
     *      ))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(AchievementShowRequest $request, int $id): AchievementResource{
        $this->validateHeaders($request);
        return new AchievementResource($this->achievementService->show($id));
    }

    /**
     * @OA\Post (
     *      path="/api/achievements/create",
     *      tags={"Achievements"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Achievement",
     *      description="Admin and Developer only. created_by is taken from the authenticated user.",
     *      @OA\RequestBody(required=true, @OA\JsonContent(required={"name","level","icon_key","background_color","is_active"},
     *          @OA\Property(property="name", type="string", example="First Course"),
     *          @OA\Property(property="family_key", type="string", nullable=true, example="onboarding"),
     *          @OA\Property(property="level", type="string", enum={"bronze","silver","gold","platinum"}, example="gold"),
     *          @OA\Property(property="icon_key", type="string", enum={"medal","trophy","crown","star","fire","lightning","graduation_cap","book_open","rocket","target","diamond","shield_star","compass","flag","sparkle","lightbulb","seal","certificate","puzzle_piece","heart","mountains","feather","sun","check_circle"}, example="trophy"),
     *          @OA\Property(property="background_color", type="string", enum={"#b91c1c","#c2410c","#b45309","#ca8a04","#4d7c0f","#15803d","#0f766e","#0e7490","#0369a1","#1d4ed8","#6d28d9","#a21caf","#be185d","#be123c","#3f3f46","#ffffff"}, example="#b91c1c"),
     *          @OA\Property(property="is_active", type="boolean", example=true),
     *          @OA\Property(property="description", type="string", nullable=true, example="Completed the first course")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="First Course"),
     *              @OA\Property(property="createdBy", type="object", description="Author (UserNestedResource)"),
     *              @OA\Property(property="family_key", type="string", nullable=true, example="onboarding"),
     *              @OA\Property(property="level", type="string", enum={"bronze","silver","gold","platinum"}, example="gold"),
     *              @OA\Property(property="icon_key", type="string", enum={"medal","trophy","crown","star","fire","lightning","graduation_cap","book_open","rocket","target","diamond","shield_star","compass","flag","sparkle","lightbulb","seal","certificate","puzzle_piece","heart","mountains","feather","sun","check_circle"}, example="trophy"),
     *              @OA\Property(property="background_color", type="string", enum={"#b91c1c","#c2410c","#b45309","#ca8a04","#4d7c0f","#15803d","#0f766e","#0e7490","#0369a1","#1d4ed8","#6d28d9","#a21caf","#be185d","#be123c","#3f3f46","#ffffff"}, example="#b91c1c"),
     *              @OA\Property(property="is_active", type="boolean", example=true),
     *              @OA\Property(property="description", type="string", nullable=true, example="Completed the first course"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2026-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2026-01-01T00:00:00Z")
     *      ))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function create(AchievementCreateRequest $request): AchievementResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = AchievementServiceDTO::fromArray($request->validated());
        return new AchievementResource($this->achievementService->create($dto));
    }

    /**
     * @OA\Patch (
     *      path="/api/achievements/{id}",
     *      tags={"Achievements"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Achievement",
     *      description="Admin and Developer only. All fields are optional, but the body cannot be empty.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          @OA\Property(property="name", type="string", example="First Course"),
     *          @OA\Property(property="family_key", type="string", nullable=true, example="onboarding"),
     *          @OA\Property(property="level", type="string", enum={"bronze","silver","gold","platinum"}, example="gold"),
     *          @OA\Property(property="icon_key", type="string", enum={"medal","trophy","crown","star","fire","lightning","graduation_cap","book_open","rocket","target","diamond","shield_star","compass","flag","sparkle","lightbulb","seal","certificate","puzzle_piece","heart","mountains","feather","sun","check_circle"}, example="trophy"),
     *          @OA\Property(property="background_color", type="string", enum={"#b91c1c","#c2410c","#b45309","#ca8a04","#4d7c0f","#15803d","#0f766e","#0e7490","#0369a1","#1d4ed8","#6d28d9","#a21caf","#be185d","#be123c","#3f3f46","#ffffff"}, example="#b91c1c"),
     *          @OA\Property(property="is_active", type="boolean", example=true),
     *          @OA\Property(property="description", type="string", nullable=true, example="Completed the first course")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="First Course"),
     *              @OA\Property(property="createdBy", type="object", description="Author (UserNestedResource)"),
     *              @OA\Property(property="family_key", type="string", nullable=true, example="onboarding"),
     *              @OA\Property(property="level", type="string", enum={"bronze","silver","gold","platinum"}, example="gold"),
     *              @OA\Property(property="icon_key", type="string", enum={"medal","trophy","crown","star","fire","lightning","graduation_cap","book_open","rocket","target","diamond","shield_star","compass","flag","sparkle","lightbulb","seal","certificate","puzzle_piece","heart","mountains","feather","sun","check_circle"}, example="trophy"),
     *              @OA\Property(property="background_color", type="string", enum={"#b91c1c","#c2410c","#b45309","#ca8a04","#4d7c0f","#15803d","#0f766e","#0e7490","#0369a1","#1d4ed8","#6d28d9","#a21caf","#be185d","#be123c","#3f3f46","#ffffff"}, example="#b91c1c"),
     *              @OA\Property(property="is_active", type="boolean", example=true),
     *              @OA\Property(property="description", type="string", nullable=true, example="Completed the first course"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2026-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2026-01-01T00:00:00Z")
     *      ))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function update(AchievementUpdateRequest $request, int $id): AchievementResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = AchievementServiceDTO::fromArray($request->validated());
        return new AchievementResource($this->achievementService->update($dto, $id));
    }

    /**
     * @OA\Put (
     *      path="/api/achievements/{id}/seen-at",
     *      tags={"Achievements"},
     *      security={{"bearerAuth":{}}},
     *      summary="Mark Achievement as seen",
     *      description="Sets seen_at of the authenticated user link to the current time (user_id and seen_at sent by the client are ignored). The user must already own the achievement. Not idempotent: each call overwrites seen_at. Student, Admin and Developer only. The response is the achievement itself, without seen_at: read seen_at from GET /api/users/{id}.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="First Course"),
     *              @OA\Property(property="createdBy", type="object", description="Author (UserNestedResource)"),
     *              @OA\Property(property="family_key", type="string", nullable=true, example="onboarding"),
     *              @OA\Property(property="level", type="string", enum={"bronze","silver","gold","platinum"}, example="gold"),
     *              @OA\Property(property="icon_key", type="string", enum={"medal","trophy","crown","star","fire","lightning","graduation_cap","book_open","rocket","target","diamond","shield_star","compass","flag","sparkle","lightbulb","seal","certificate","puzzle_piece","heart","mountains","feather","sun","check_circle"}, example="trophy"),
     *              @OA\Property(property="background_color", type="string", enum={"#b91c1c","#c2410c","#b45309","#ca8a04","#4d7c0f","#15803d","#0f766e","#0e7490","#0369a1","#1d4ed8","#6d28d9","#a21caf","#be185d","#be123c","#3f3f46","#ffffff"}, example="#b91c1c"),
     *              @OA\Property(property="is_active", type="boolean", example=true),
     *              @OA\Property(property="description", type="string", nullable=true, example="Completed the first course"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2026-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2026-01-01T00:00:00Z")
     *      ))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="The user does not have this achievement", @OA\JsonContent(@OA\Property(property="message", type="string", example="The user does not have this achievement."))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function updateSeenAt(AchievementUpdateSeentAtRequest $request, int $id): AchievementResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = AchievementServiceDTO::fromArray($request->validated());
        return new AchievementResource($this->achievementService->updateSeenAt($dto, $id));
    }

    /**
     * @OA\Delete (
     *      path="/api/achievements/{id}",
     *      tags={"Achievements"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Achievement",
     *      description="Admin and Developer only.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function delete(AchievementDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->achievementService->delete($id);
        return response()->json(null, 204);
    }

    /**
     * @param AchievementRestoreRequest $request
     * @param int $id
     * @return AchievementResource
     * @OA\Post(
     *      path="/api/achievements/{id}/restore",
     *      tags={"Achievements"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Achievement",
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
     *              @OA\Property(property="message", type="string", example="Achievement 1 is not deleted.")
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
    public function restore(AchievementRestoreRequest $request, int $id): AchievementResource
    {
        $this->validateHeaders($request);

        return new AchievementResource($this->achievementService->restore($id));
    }
}
