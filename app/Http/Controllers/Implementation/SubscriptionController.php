<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\SubscriptionServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\SubscriptionCreateRequest;
use App\Http\Requests\Subscription\SubscriptionDeleteRequest;
use App\Http\Requests\Subscription\SubscriptionListRequest;
use App\Http\Requests\Subscription\SubscriptionShowRequest;
use App\Http\Requests\Subscription\SubscriptionUpdateRequest;
use App\Http\Resources\SubscriptionResource;
use App\Services\Contracts\SubscriptionServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Subscription\SubscriptionRestoreRequest;

class SubscriptionController extends Controller
{
    private SubscriptionServiceInterface $subscriptionService;

    public function __construct(SubscriptionServiceInterface $subscriptionService){
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * @param SubscriptionListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get(
     *      path="/api/subscriptions/list",
     *      tags={"Subscriptions"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Subscriptions",
     *      @OA\Parameter(
     *          name="subscriber_id",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="publisher_id",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="reason",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", enum={"course_enrollment", "instance_admin", "admin_global"}, example="course_enrollment")
     *      ),
     *      @OA\Parameter(
     *          name="perPage",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=10)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="subscriber", type="object"),
     *                  @OA\Property(property="publisher", type="object"),
     *                  @OA\Property(property="reason", type="string", example="course_enrollment"),
     *                  @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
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
    public function list(SubscriptionListRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);
        $dto = SubscriptionServiceDTO::fromArray($request->validated());
        return SubscriptionResource::collection($this->subscriptionService->list($dto));
    }

    /**
     * @param SubscriptionListRequest $request
     * @param int $id
     * @return SubscriptionResource
     * @OA\Get(
     *      path="/api/subscriptions/{id}",
     *      tags={"Subscriptions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Subscription",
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
     *              @OA\Property(property="subscriber", type="object"),
     *              @OA\Property(property="publisher", type="object"),
     *              @OA\Property(property="reason", type="string", example="course_enrollment"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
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
    public function show(SubscriptionShowRequest $request, int $id): SubscriptionResource
    {
        $this->validateHeaders($request);
        return new SubscriptionResource($this->subscriptionService->show($id));
    }

    /**
     * @param SubscriptionCreateRequest $request
     * @return SubscriptionResource
     * @OA\Post(
     *      path="/api/subscriptions/create",
     *      tags={"Subscriptions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Subscription",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"subscriber_id", "publisher_id", "reason"},
     *              @OA\Property(property="subscriber_id", type="integer", example=1),
     *              @OA\Property(property="publisher_id", type="integer", example=2),
     *              @OA\Property(property="reason", type="string", enum={"course_enrollment", "instance_admin", "admin_global"}, example="course_enrollment")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="subscriber", type="object"),
     *              @OA\Property(property="publisher", type="object"),
     *              @OA\Property(property="reason", type="string", example="course_enrollment"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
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
    public function create(SubscriptionCreateRequest $request): SubscriptionResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = SubscriptionServiceDTO::fromArray($request->validated());
        return new SubscriptionResource($this->subscriptionService->create($dto));
    }

    /**
     * @param SubscriptionUpdateRequest $request
     * @param int $id
     * @return SubscriptionResource
     * @OA\Patch(
     *      path="/api/subscriptions/{id}",
     *      tags={"Subscriptions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Subscription",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="subscriber_id", type="integer", example=1),
     *              @OA\Property(property="publisher_id", type="integer", example=2),
     *              @OA\Property(property="reason", type="string", enum={"course_enrollment", "instance_admin", "admin_global"}, example="course_enrollment")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="subscriber", type="object"),
     *              @OA\Property(property="publisher", type="object"),
     *              @OA\Property(property="reason", type="string", example="course_enrollment"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2024-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2024-01-01T00:00:00Z")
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
    public function update(SubscriptionUpdateRequest $request, int $id): SubscriptionResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = SubscriptionServiceDTO::fromArray($request->validated());
        return new SubscriptionResource($this->subscriptionService->update($dto, $id));
    }

    /**
     * @param SubscriptionListRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/subscriptions/{id}",
     *      tags={"Subscriptions"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Subscription",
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
    public function delete(SubscriptionDeleteRequest $request, int $id): JsonResponse
    {
        $this->validateHeaders($request);
        $this->subscriptionService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }
}
