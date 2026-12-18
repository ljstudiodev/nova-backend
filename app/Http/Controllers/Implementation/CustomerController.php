<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\CustomerServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CustomerCreateRequest;
use App\Http\Requests\Customer\CustomerDeleteRequest;
use App\Http\Requests\Customer\CustomerListRequest;
use App\Http\Requests\Customer\CustomerShowRequest;
use App\Http\Requests\Customer\CustomerUpdateRequest;
use App\Http\Resources\CustomerResource;
use App\Services\Contracts\CustomerServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\Customer\CustomerRestoreRequest;

class CustomerController extends Controller
{
    private CustomerServiceInterface $customerService;
    public function __construct(CustomerServiceInterface $customerService){
        $this->customerService = $customerService;
    }

    /**
     * @param CustomerListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *      path="/api/customers/list",
     *      tags={"Customers"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Customers",
     *      @OA\Parameter(
     *          name="tenant_id",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="company_alias",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="Nome Fantasia")
     *      ),
     *      @OA\Parameter(
     *          name="company_name",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="Razão Social")
     *      ),
     *      @OA\Parameter(
     *          name="company_doc",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="Doc companhia")
     *      ),
     *      @OA\Parameter(
     *          name="phone",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="1199999999")
     *      ),
     *      @OA\Parameter(
     *          name="site",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="www.site.com")
     *      ),
     *      @OA\Parameter(
     *          name="country_id",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="state",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="São Paulo")
     *      ),
     *      @OA\Parameter(
     *          name="city",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="São Paulo")
     *      ),
     *      @OA\Parameter(
     *          name="zipcode",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="000-11111")
     *      ),
     *      @OA\Parameter(
     *          name="address",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="Rua teste 123")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(
     *                      property="tenant",
     *                      type="object",
     *                      @OA\Property(property="id", type="integer", example=1),
     *                      @OA\Property(property="name", type="string", example="TenantName"),
     *                      @OA\Property(property="created_at", type="string", example="1970-01-01")
     *                  ),
     *                  @OA\Property(property="company_alias", type="string", example="Nome Fantasia"),
     *                  @OA\Property(property="company_name", type="string", example="Razão Social"),
     *                  @OA\Property(property="company_doc", type="string", example="Company Document"),
     *                  @OA\Property(property="phone", type="string", example="11999999999"),
     *                  @OA\Property(property="site", type="string", example="www.site.com"),
     *                  @OA\Property(property="address", type="string", example="endereço 156"),
     *                  @OA\Property(property="country", type="string", example="Brazil"),
     *                  @OA\Property(property="state", type="string", example="São Paulo"),
     *                  @OA\Property(property="city", type="string", example="São Paulo"),
     *                  @OA\Property(property="zipcode", type="string", example="000-11111"),
     *                  @OA\Property(property="created_at", type="string", example="1970-01-01")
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
    public function list(CustomerListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $validated = $request->validated();

        $dto = CustomerServiceDTO::fromArray($validated);
        return CustomerResource::collection($this->customerService->list($dto));
    }

    /**
     * @param CustomerListRequest $request
     * @param $id
     * @return CustomerResource
     * @OA\Get (
     *      path="/api/customers/{id}",
     *      tags={"Customers"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Customer",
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
     *              @OA\Property(
     *                  property="tenant",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="TenantName"),
     *                  @OA\Property(property="created_at", type="string", example="1970-01-01")
     *              ),
     *              @OA\Property(property="company_alias", type="string", example="Nome Fantasia"),
     *              @OA\Property(property="company_name", type="string", example="Razão Social"),
     *              @OA\Property(property="company_doc", type="string", example="Company Document"),
     *              @OA\Property(property="phone", type="string", example="11999999999"),
     *              @OA\Property(property="site", type="string", example="www.site.com"),
     *              @OA\Property(property="address", type="string", example="endereço 156"),
     *              @OA\Property(property="country", type="string", example="Brazil"),
     *              @OA\Property(property="state", type="string", example="São Paulo"),
     *              @OA\Property(property="city", type="string", example="São Paulo"),
     *              @OA\Property(property="zipcode", type="string", example="000-11111"),
     *              @OA\Property(property="created_at", type="string", example="1970-01-01")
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
    public function show(CustomerShowRequest $request, $id): CustomerResource{
        $this->validateHeaders($request);

        return new CustomerResource($this->customerService->show($id));
    }

    /**
     * @param CustomerCreateRequest $request
     * @return CustomerResource
     * @OA\Post (
     *      path="/api/customers/create",
     *      tags={"Customers"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Customer",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"tenant_id", "company_alias", "company_name", "company_doc", "address", "country_id", "zipcode"},
     *              @OA\Property(property="tenant_id", type="integer", example=1),
     *              @OA\Property(property="company_alias", type="string", example="Nome Fantasia"),
     *              @OA\Property(property="company_name", type="string", example="Razão Social"),
     *              @OA\Property(property="company_doc", type="string", example="Doc companhia"),
     *              @OA\Property(property="phone", type="string", example="1199999999"),
     *              @OA\Property(property="site", type="string", example="www.site.com"),
     *              @OA\Property(property="country_id", type="integer", example=1),
     *              @OA\Property(property="state", type="string", example="São Paulo"),
     *              @OA\Property(property="city", type="string", example="São Paulo"),
     *              @OA\Property(property="zipcode", type="string", example="000-11111"),
     *              @OA\Property(property="address", type="string", example="Rua teste 123")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(
     *                  property="tenant",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="TenantName"),
     *                  @OA\Property(property="created_at", type="string", example="1970-01-01")
     *              ),
     *              @OA\Property(property="company_alias", type="string", example="Nome Fantasia"),
     *              @OA\Property(property="company_name", type="string", example="Razão Social"),
     *              @OA\Property(property="company_doc", type="string", example="Company Document"),
     *              @OA\Property(property="phone", type="string", example="11999999999"),
     *              @OA\Property(property="site", type="string", example="www.site.com"),
     *              @OA\Property(property="address", type="string", example="endereço 156"),
     *              @OA\Property(property="country", type="string", example="Brazil"),
     *              @OA\Property(property="state", type="string", example="São Paulo"),
     *              @OA\Property(property="city", type="string", example="São Paulo"),
     *              @OA\Property(property="zipcode", type="string", example="000-11111"),
     *              @OA\Property(property="created_at", type="string", example="1970-01-01")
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
    public function create(CustomerCreateRequest $request): CustomerResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $validated = $request->validated();

        $dto = CustomerServiceDTO::fromArray($validated);
        return new CustomerResource($this->customerService->create($dto));
    }

    /**
     * @param CustomerUpdateRequest $request
     * @param $id
     * @return CustomerResource
     * @OA\Patch (
     *      path="/api/customers/{id}",
     *      tags={"Customers"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Customer",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="tenant_id", type="integer", example=1),
     *              @OA\Property(property="company_alias", type="string", example="Nome Fantasia"),
     *              @OA\Property(property="company_name", type="string", example="Razão Social"),
     *              @OA\Property(property="company_doc", type="string", example="Doc companhia"),
     *              @OA\Property(property="phone", type="string", example="1199999999"),
     *              @OA\Property(property="site", type="string", example="www.site.com"),
     *              @OA\Property(property="country_id", type="integer", example=1),
     *              @OA\Property(property="state", type="string", example="São Paulo"),
     *              @OA\Property(property="city", type="string", example="São Paulo"),
     *              @OA\Property(property="zipcode", type="string", example="000-11111"),
     *              @OA\Property(property="address", type="string", example="Rua teste 123")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(
     *                  property="tenant",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="TenantName"),
     *                  @OA\Property(property="created_at", type="string", example="1970-01-01")
     *              ),
     *              @OA\Property(property="company_alias", type="string", example="Nome Fantasia"),
     *              @OA\Property(property="company_name", type="string", example="Razão Social"),
     *              @OA\Property(property="company_doc", type="string", example="Company Document"),
     *              @OA\Property(property="phone", type="string", example="11999999999"),
     *              @OA\Property(property="site", type="string", example="www.site.com"),
     *              @OA\Property(property="address", type="string", example="endereço 156"),
     *              @OA\Property(property="country", type="string", example="Brazil"),
     *              @OA\Property(property="state", type="string", example="São Paulo"),
     *              @OA\Property(property="city", type="string", example="São Paulo"),
     *              @OA\Property(property="zipcode", type="string", example="000-11111"),
     *              @OA\Property(property="created_at", type="string", example="1970-01-01")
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
    public function update(CustomerUpdateRequest $request, $id): CustomerResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = CustomerServiceDTO::fromArray($validated);
        return new CustomerResource($this->customerService->update($dto, $id));
    }

    /**
     * @param CustomerListRequest $request
     * @param $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/customers/{id}",
     *      tags={"Customers"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Customer",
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
    public function delete(CustomerDeleteRequest $request, $id): JsonResponse{
        $this->validateHeaders($request);
        $this->customerService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param CustomerRestoreRequest $request
     * @param int $id
     * @return CustomerResource
     * @OA\Post(
     *      path="/api/customers/{id}/restore",
     *      tags={"Customers"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Customer",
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
     *              @OA\Property(property="message", type="string", example="Customer 1 is not deleted.")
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
    public function restore(CustomerRestoreRequest $request, int $id): CustomerResource
    {
        $this->validateHeaders($request);

        return new CustomerResource($this->customerService->restore($id));
    }
}
