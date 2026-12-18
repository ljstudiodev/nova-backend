<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\TenantServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\TenantCreateRequest;
use App\Http\Requests\Tenant\TenantDeleteRequest;
use App\Http\Requests\Tenant\TenantGetByUserRequest;
use App\Http\Requests\Tenant\TenantListRequest;
use App\Http\Requests\Tenant\TenantShowRequest;
use App\Http\Requests\Tenant\TenantUpdateRequest;
use App\Http\Resources\TenantResource;
use App\Services\Contracts\TenantServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Tenant\TenantRestoreRequest;

class TenantController extends Controller
{
    private TenantServiceInterface $tenantService;

    public function __construct(TenantServiceInterface $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * @param TenantListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *      path="/api/tenants/list",
     *      tags={"Tenants"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Tenants",
     *      @OA\Parameter(
     *          name="name",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="TenantName")
     *      ),
     *      @OA\Parameter(
     *          name="logo",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="logo.png")
     *      ),
     *      @OA\Parameter(
     *          name="icon",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="icon.png")
     *      ),
     *      @OA\Parameter(
     *          name="dominant_color",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="#FF5733")
     *      ),
     *      @OA\Parameter(
     *          name="secondary_color",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="#3498DB")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="TenantName"),
     *                  @OA\Property(property="logo", type="string", example="logo.png"),
     *                  @OA\Property(property="icon", type="string", example="icon.png"),
     *                  @OA\Property(property="dominant_color", type="string", example="#FF5733"),
     *                  @OA\Property(property="secondary_color", type="string", example="#3498DB")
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
    public function list(TenantListRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);
        $dto = TenantServiceDTO::fromArray($request->validated());
        return TenantResource::collection($this->tenantService->list($dto));
    }

    /**
     * @param TenantListRequest $request
     * @param int $id
     * @return TenantResource
     * @OA\Get (
     *      path="/api/tenants/{id}",
     *      tags={"Tenants"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Tenants",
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
     *              @OA\Property(property="name", type="string", example="TenantName"),
     *              @OA\Property(property="logo", type="string", example="logo.png"),
     *              @OA\Property(property="icon", type="string", example="icon.png"),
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
     *  )
     */
    public function show(TenantShowRequest $request, int $id): TenantResource
    {
        $this->validateHeaders($request);
        return new TenantResource($this->tenantService->show($id));
    }

    /**
     * @param TenantCreateRequest $request
     * @return TenantResource
     * @OA\Post (
     *      path="/api/tenants/create",
     *      tags={"Tenants"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Tenants",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\MediaType(
     *              mediaType="multipart/form-data",
     *              @OA\Schema(
     *                  required={"name", "dominant_color", "secondary_color"},
     *                  @OA\Property(property="name", type="string", example="TenantName"),
     *                  @OA\Property(property="logo", type="string", format="binary"),
     *                  @OA\Property(property="icon", type="string", format="binary"),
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
     *              @OA\Property(property="name", type="string", example="TenantName"),
     *              @OA\Property(property="logo", type="string", example="tenants/logos/abc123.png"),
     *              @OA\Property(property="icon", type="string", example="tenants/icons/def456.png"),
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
    public function create(TenantCreateRequest $request): TenantResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = TenantServiceDTO::fromArray($request->validated());

        return new TenantResource($this->tenantService->create($dto));
    }

    /**
     * @param TenantUpdateRequest $request
     * @param int $id
     * @return TenantResource
     * @OA\Patch (
     *      path="/api/tenants/{id}",
     *      tags={"Tenants"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Tenants",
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
     *                  required={"name", "dominant_color", "secondary_color"},
     *                  @OA\Property(property="name", type="string", example="TenantName"),
     *                  @OA\Property(property="remove_logo", type="boolean", description="true removes the current logo (blob deleted; column cleared by the Azure webhook)", example=false),
     *                  @OA\Property(property="remove_icon", type="boolean", description="true removes the current icon (blob deleted; column cleared by the Azure webhook)", example=false),
     *                  @OA\Property(property="remove_video_intro", type="boolean", description="true removes the current intro video (blob deleted; video_path cleared by the Azure webhook)", example=false),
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
     *              @OA\Property(property="name", type="string", example="TenantName"),
     *              @OA\Property(property="logo", type="string", example="tenants/logos/abc123.png"),
     *              @OA\Property(property="icon", type="string", example="tenants/icons/def456.png"),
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
    public function update(TenantUpdateRequest $request, int $id): TenantResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = TenantServiceDTO::fromArray($request->validated());

        return new TenantResource($this->tenantService->update($dto, $id));
    }

    /**
     * @param TenantListRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/tenants/{id}",
     *      tags={"Tenants"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Tenant",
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
    public function delete(TenantDeleteRequest $request, int $id): JsonResponse
    {
        $this->validateHeaders($request);
        $this->tenantService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * Get default tenant (public endpoint)
     * Returns the first tenant or a specific default tenant
     *
     * @return TenantResource
     *
     * @OA\Get(
     *      path="/api/tenant/default",
     *      tags={"Tenants"},
     *      summary="Get Default Tenant (Public)",
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="Default Tenant"),
     *              @OA\Property(property="logo", type="string", example="http://localhost/storage/tenants/logos/default.png"),
     *              @OA\Property(property="icon", type="string", example="http://localhost/storage/tenants/icons/default.png"),
     *              @OA\Property(
     *                  property="theme",
     *                  type="object",
     *                  @OA\Property(property="primary", type="string", example="#3B82F6"),
     *                  @OA\Property(property="secondary", type="string", example="#8B5CF6")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="No default tenant found")
     *          )
     *      )
     *  )
     */
    public function getDefault(Request $request): TenantResource
    {
        $this->validateHeaders($request);
        return new TenantResource($this->tenantService->getDefault());
    }

    /**
     * @OA\Post(
     *      path="/api/tenants/change-default-tenant/{id}",
     *      tags={"Tenants"},
     *      security={{"bearerAuth":{}}},
     *      summary="Change Default Tenant",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="name", type="string", example="TenantName")
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function changeDefaultTenant(TenantShowRequest $request, int $id): TenantResource{
        $this->validateHeaders($request);
        return new TenantResource($this->tenantService->changeDefaultTenant($id));
    }

    /**
     * Get tenant by user ID
     * Returns tenant through User -> Customer -> Tenant relationship
     *
     * @param TenantGetByUserRequest $request
     * @param int $id
     * @return TenantResource
     *
     * @OA\Get(
     *      path="/api/tenant/user/{id}",
     *      tags={"Tenants"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get Tenant by User ID",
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
     *              @OA\Property(property="name", type="string", example="My Company"),
     *              @OA\Property(property="logo", type="string", example="http://localhost/storage/tenants/logos/company.png"),
     *              @OA\Property(property="icon", type="string", example="http://localhost/storage/tenants/icons/company.png"),
     *              @OA\Property(
     *                  property="theme",
     *                  type="object",
     *                  @OA\Property(property="primary", type="string", example="#EF4444"),
     *                  @OA\Property(property="secondary", type="string", example="#F59E0B")
     *              )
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
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Tenant not found for this user")
     *          )
     *      )
     *  )
     */
    public function getTenantByUserId(TenantGetByUserRequest $request, int $id): TenantResource
    {
        $this->validateHeaders($request);

        return new TenantResource(
            $this->tenantService->getTenantByUserId($id)
        );
    }

    /**
     * @param TenantRestoreRequest $request
     * @param int $id
     * @return TenantResource
     * @OA\Post(
     *      path="/api/tenants/{id}/restore",
     *      tags={"Tenants"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Tenant",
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
     *              @OA\Property(property="message", type="string", example="Tenant 1 is not deleted.")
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
    public function restore(TenantRestoreRequest $request, int $id): TenantResource
    {
        $this->validateHeaders($request);

        return new TenantResource($this->tenantService->restore($id));
    }
}
