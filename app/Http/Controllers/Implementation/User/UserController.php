<?php

namespace App\Http\Controllers\Implementation\User;

use App\DTO\Service\User\UserServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserCreateRequest;
use App\Http\Requests\User\UserDeleteRequest;
use App\Http\Requests\User\UserHardDeleteRequest;
use App\Http\Requests\User\UserListRequest;
use App\Http\Requests\User\UserProfileRequest;
use App\Http\Requests\User\UserShowRequest;
use App\Http\Requests\User\UserUpdateRequest;
use App\Http\Resources\UserAchievementProgressResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserProfileResource;
use App\Services\Contracts\User\UserServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\User\UserRestoreRequest;

class UserController extends Controller
{
    private UserServiceInterface $userService;
    public function __construct(UserServiceInterface $userService){
        $this->userService = $userService;
    }

    /**
     * @param UserListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *      path="/api/users/list",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Users",
     *      @OA\Parameter(
     *          name="name",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="UserName")
     *      ),
     *      @OA\Parameter(
     *          name="email",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="example@email.com")
     *      ),
     *      @OA\Parameter(
     *          name="customer_id",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="user_doc",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="999.999.999-99")
     *      ),
     *      @OA\Parameter(
     *          name="phone",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="11999999999")
     *      ),
     *      @OA\Parameter(
     *          name="role",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="Admin")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="UserName"),
     *                  @OA\Property(property="email", type="string", example="user@email.com"),
     *                  @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *                  @OA\Property(property="phone", type="string", example="11999999999"),
     *                  @OA\Property(
     *                      property="roles",
     *                      type="array",
     *                      @OA\Items(type="string"),
     *                      example={"Admin", "Manager"}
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
    public function list(UserListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $validated = $request->validated();
        $dto = UserServiceDTO::fromArray($validated);

        return UserResource::collection($this->userService->list($dto));
    }

    /**
     * @param UserListRequest $request
     * @param int $id
     * @return UserResource
     * @OA\Get (
     *      path="/api/users/{id}",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show User",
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
     *              @OA\Property(property="name", type="string", example="UserName"),
     *              @OA\Property(property="email", type="string", example="user@email.com"),
     *              @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *              @OA\Property(property="phone", type="string", example="11999999999"),
     *              @OA\Property(
     *                  property="roles",
     *                  type="array",
     *                  @OA\Items(type="string"),
     *                  example={"Admin", "Manager"}
     *              ),
     *              @OA\Property(
     *                  property="achievements",
     *                  type="array",
     *                  description="Only the achievements the user earned. A new (unseen) one has seen_at null.",
     *                  @OA\Items(
     *                      @OA\Property(property="id", type="integer", example=1),
     *                      @OA\Property(property="name", type="string", example="First Course"),
     *                      @OA\Property(property="created_by", type="integer", example=1),
     *                      @OA\Property(property="family_key", type="string", nullable=true, example="onboarding"),
     *                      @OA\Property(property="level", type="string", example="gold"),
     *                      @OA\Property(property="icon_key", type="string", example="trophy"),
     *                      @OA\Property(property="background_color", type="string", example="#b91c1c"),
     *                      @OA\Property(property="is_active", type="boolean", example=true),
     *                      @OA\Property(property="description", type="string", nullable=true, example="Completed the first course"),
     *                      @OA\Property(property="earned_at", type="string", format="date-time", example="2026-03-10T08:30:00Z", description="When the user earned it"),
     *                      @OA\Property(property="seen_at", type="string", format="date-time", nullable=true, example=null, description="Null until the user marks it as seen (PUT /api/achievements/{id}/seen-at)"),
     *                      @OA\Property(property="created_at", type="string", format="date-time", example="2026-01-01T00:00:00Z"),
     *                      @OA\Property(property="updated_at", type="string", format="date-time", example="2026-01-01T00:00:00Z")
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
    public function show(UserShowRequest $request, int $id): UserResource{
        $this->validateHeaders($request);

        return new UserResource($this->userService->show($id));
    }

    /**
     * @param UserProfileRequest $request
     * @param int $id
     * @return UserProfileResource
     * @OA\Get (
     *      path="/api/users/profile/{id}",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show User Profile",
     *      description="Returns the limited profile of a user (name, active courses as instructor and active newsletters). Access is scoped by tenant/customer according to the requester role.",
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
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="UserName"),
     *                  @OA\Property(
     *                      property="courses",
     *                      type="array",
     *                      description="Courses where the user is the instructor",
     *                      @OA\Items(
     *                          @OA\Property(property="id", type="integer", example=1),
     *                          @OA\Property(property="name", type="string", example="Course name"),
     *                          @OA\Property(property="price", type="number", format="float", example=199.9),
     *                          @OA\Property(property="certificate_validity_months", type="integer", example=12),
     *                          @OA\Property(property="course_dependency_id", type="integer", nullable=true, example=null),
     *                          @OA\Property(property="training_id", type="integer", example=1),
     *                          @OA\Property(property="created_by", type="integer", example=1),
     *                          @OA\Property(property="instructor_id", type="integer", example=1),
     *                          @OA\Property(property="supervisor_id", type="integer", nullable=true, example=null),
     *                          @OA\Property(property="created_at", type="string", example="01/01/2026 10:00:00"),
     *                          @OA\Property(property="updated_at", type="string", example="01/01/2026 10:00:00")
     *                      )
     *                  ),
     *                  @OA\Property(
     *                      property="newsletters",
     *                      type="array",
     *                      @OA\Items(
     *                          @OA\Property(property="id", type="integer", example=1),
     *                          @OA\Property(property="title", type="string", example="Newsletter title"),
     *                          @OA\Property(property="content", type="string", example="Content"),
     *                          @OA\Property(property="media_path", type="string", nullable=true, example="https://account.blob.core.windows.net/container/newsletters/img.png"),
     *                          @OA\Property(property="created_at", type="string", example="01/01/2026 10:00:00"),
     *                          @OA\Property(property="updated_at", type="string", example="01/01/2026 10:00:00")
     *                      )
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
    public function profile(UserProfileRequest $request, int $id): UserProfileResource{
        $this->validateHeaders($request);

        return new UserProfileResource($this->userService->profile($id));
    }

    /**
     * @param UserCreateRequest $request
     * @return UserResource
     * @OA\Post(
     *      path="/api/users/create",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create User",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name", "email", "password", "password_confirmation", "user_doc", "roles"},
     *              @OA\Property(property="name", type="string", example="UserName"),
     *              @OA\Property(property="email", type="string", example="user@email.com"),
     *              @OA\Property(property="password", type="string", format="password", example="ABC12345"),
     *              @OA\Property(property="password_confirmation", type="string", format="password", example="ABC12345"),
     *              @OA\Property(property="customer_id", type="integer", example=1),
     *              @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *              @OA\Property(property="phone", type="string", example="11999999999"),
     *              @OA\Property(
     *                  property="roles",
     *                  type="array",
     *                  @OA\Items(type="string"),
     *                  example={"Admin", "Manager"}
     *              ),
     *              @OA\Property(
     *                  property="courses",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      required={"course_id", "price_paid", "is_completed"},
     *                      @OA\Property(property="course_id", type="integer", example=1),
     *                      @OA\Property(property="price_paid", type="integer", example=1),
     *                      @OA\Property(property="is_completed", type="boolean")
     *                  ),
     *                  example={
     *                      {"course_id": 1, "price_paid": 1.50, "is_completed": true},
     *                      {"course_id": 2, "price_paid": 10.50, "is_completed": false},
     *                  }
     *              ),
     *              @OA\Property(property="groups", type="array", @OA\Items(type="integer"), example={1, 2})
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="UserName"),
     *              @OA\Property(property="email", type="string", example="user@email.com"),
     *              @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *              @OA\Property(property="phone", type="string", example="11999999999"),
     *              @OA\Property(
     *                  property="roles",
     *                  type="array",
     *                  @OA\Items(type="string"),
     *                  example={"Admin", "Manager"}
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
     *              @OA\Property(property="message", type="string", example="The email has already been taken.")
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
    public function create(UserCreateRequest $request): UserResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();
        $dto = UserServiceDTO::fromArray($validated);

        return new UserResource($this->userService->create($dto));
    }

    /**
     * @param UserUpdateRequest $request
     * @param $id
     * @return UserResource
     * @OA\Patch(
     *      path="/api/users/{id}",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update User",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="name", type="string", example="UserName"),
     *              @OA\Property(property="email", type="string", example="user@email.com"),
     *              @OA\Property(property="password", type="string", format="password", example="ABC12345"),
     *              @OA\Property(property="password_confirmation", type="string", format="password", description="Required when password is sent", example="ABC12345"),
     *              @OA\Property(property="customer_id", type="integer", example=1),
     *              @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *              @OA\Property(property="phone", type="string", example="11999999999"),
     *              @OA\Property(
     *                  property="roles",
     *                  type="array",
     *                  @OA\Items(type="string"),
     *                  example={"Admin", "Manager"}
     *              ),
     *              @OA\Property(
     *                  property="courses",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      required={"course_id", "price_paid", "is_completed"},
     *                      @OA\Property(property="course_id", type="integer", example=1),
     *                      @OA\Property(property="price_paid", type="integer", example=1),
     *                      @OA\Property(property="is_completed", type="boolean")
     *                  ),
     *                  example={
     *                     {"course_id": 1, "price_paid": 1.50, "is_completed": true},
     *                     {"course_id": 2, "price_paid": 10.50, "is_completed": false},
     *                  }
     *              ),
     *              @OA\Property(property="groups", type="array", @OA\Items(type="integer"), example={1, 2})
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="UserName"),
     *              @OA\Property(property="email", type="string", example="user@email.com"),
     *              @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *              @OA\Property(property="phone", type="string", example="11999999999"),
     *              @OA\Property(
     *                  property="roles",
     *                  type="array",
     *                  @OA\Items(type="string"),
     *                  example={"Admin", "Manager"}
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
     *              @OA\Property(property="message", type="string", example="The email has already been taken.")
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
    public function update(UserUpdateRequest $request, $id): UserResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = UserServiceDTO::fromArray($validated);

        return new UserResource($this->userService->update($dto, $id));
    }

    /**
     * @param UserListRequest $request
     * @param $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/users/{id}",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete User",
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
    public function delete(UserDeleteRequest $request, $id): JsonResponse{
        $this->validateHeaders($request);

        $this->userService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param UserHardDeleteRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/users/{id}/hard-delete",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      summary="Permanently delete a soft deleted User",
     *      description="Removes the user from the database for good. Only users that were already soft deleted are found (an active user returns 404). Only Admin and Developer can use it. It may fail if the user still has related records (payments, certificates, courses, etc.).",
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
     *          description="Not Found (user does not exist or is not soft deleted)",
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
    public function hardDelete(UserHardDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);

        $this->userService->hardDelete($id);
        return response()->json(['message' => 'Hard Delete Success'], 204);
    }

    /**
     * @param UserRestoreRequest $request
     * @param int $id
     * @return UserResource
     * @OA\Post(
     *      path="/api/users/{id}/restore",
     *      tags={"Users"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore User",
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
     *              @OA\Property(property="message", type="string", example="User 1 is not deleted.")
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
    public function restore(UserRestoreRequest $request, int $id): UserResource
    {
        $this->validateHeaders($request);

        return new UserResource($this->userService->restore($id));
    }
}
