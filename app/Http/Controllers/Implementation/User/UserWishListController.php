<?php

namespace App\Http\Controllers\Implementation\User;

use App\DTO\Service\User\UserWishListServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserWishList\UserWishListCreateRequest;
use App\Http\Requests\UserWishList\UserWishListDeleteRequest;
use App\Http\Requests\UserWishList\UserWishListRequest;
use App\Http\Requests\UserWishList\UserWishListShowRequest;
use App\Http\Resources\UserWishListResource;
use App\Services\Contracts\User\UserWishListServiceInterface;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\UserWishList\UserWishListRestoreRequest;

class UserWishListController extends Controller
{
    private UserWishListServiceInterface $userWishListService;
    public function __construct(UserWishListServiceInterface $userWishListService){
        $this->userWishListService = $userWishListService;
    }

    /**
     * @OA\Get(
     *      path="/api/user-wish-lists/list",
     *      tags={"User Wish Lists"},
     *      security={{"bearerAuth":{}}},
     *      summary="List User Wish Lists",
     *      @OA\Parameter(name="user_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="course_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"user_id","lesson_id"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="course_id", type="integer", example=1)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(UserWishListRequest $request){
        $this->validateHeaders($request);
        $dto = UserWishListServiceDTO::fromArray($request->validated());
        $userWishLists = $this->userWishListService->list($dto);
        return UserWishListResource::collection($userWishLists);
    }

    /**
     * @OA\Get(
     *      path="/api/user-wish-lists/{id}",
     *      tags={"User Wish Lists"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show User Wish List",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="course_id", type="integer", example=1)
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(UserWishListShowRequest $request, int $id){
        $this->validateHeaders($request);
        $userWishList = $this->userWishListService->show($id);
        return new UserWishListResource($userWishList);
    }

    /**
     * @OA\Post(
     *      path="/api/user-wish-lists/create",
     *      tags={"User Wish Lists"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create User Wish List",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"user_id","course_id"},
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="course_id", type="integer", example=1)
     *      )),
     *      @OA\Response(response=201, description="Created", @OA\JsonContent(@OA\Property(property="id", type="integer", example=1))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function create(UserWishListCreateRequest $request){
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = UserWishListServiceDTO::fromArray($request->validated());
        $userWishList = $this->userWishListService->create($dto);
        return new UserWishListResource($userWishList);
    }

    /**
     * @OA\Delete(
     *      path="/api/user-wish-lists/{id}",
     *      tags={"User Wish Lists"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete User Wish List",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function delete(UserWishListDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->userWishListService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param UserWishListRestoreRequest $request
     * @param int $id
     * @return UserWishListResource
     * @OA\Post(
     *      path="/api/user-wish-lists/{id}/restore",
     *      tags={"User Wish Lists"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore UserWishList",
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
     *              @OA\Property(property="message", type="string", example="UserWishList 1 is not deleted.")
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
    public function restore(UserWishListRestoreRequest $request, int $id): UserWishListResource
    {
        $this->validateHeaders($request);

        return new UserWishListResource($this->userWishListService->restore($id));
    }
}
