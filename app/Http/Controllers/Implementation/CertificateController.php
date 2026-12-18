<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\CertificateServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Certificate\CertificateDeleteRequest;
use App\Http\Requests\Certificate\CertificateListRequest;
use App\Http\Requests\Certificate\CertificatePublicRequest;
use App\Http\Requests\Certificate\CertificateShowRequest;
use App\Http\Requests\Certificate\CertificateUpdateRequest;
use App\Http\Resources\CertificateResource;
use App\Services\Contracts\CertificateServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use App\Http\Requests\Certificate\CertificateRestoreRequest;

class CertificateController extends Controller
{
    private CertificateServiceInterface $certificateService;
    public function __construct(CertificateServiceInterface $certificateService){
        $this->certificateService = $certificateService;
    }

    /**
     * @param CertificateShowRequest $request
     * @param int $id
     * @return Response
     * @OA\Get(
     *      path="/api/certificate/get-certificate/{id}",
     *      tags={"Certificates"},
     *      security={{"bearerAuth":{}}},
     *      summary="Generate Certificate (authenticated)",
     *      description="Student can only download their own certificate. Trainer, Manager and Director only the ones of courses they supervise. Admin and Developer any.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="PDF file", @OA\MediaType(mediaType="application/pdf")),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function generateCertificate(CertificateShowRequest $request, int $id): Response{
        $this->validateHeaders($request);
        return $this->certificateService->generateCertificate(CertificateServiceDTO::fromArray($request->validated()), $id);
    }

    /**
     * @OA\Get(
     *      path="/api/certificate-by-hash/{certificate_hash}",
     *      tags={"Certificates"},
     *      summary="Generate Certificate (public via hash)",
     *      @OA\Parameter(name="certificate_hash", in="path", required=true, @OA\Schema(type="string", example="abc123xyz")),
     *      @OA\Response(response=200, description="PDF file", @OA\MediaType(mediaType="application/pdf")),
     *      @OA\Response(response=422, description="Invalid hash", @OA\JsonContent(@OA\Property(property="message", type="string", example="The selected certificate hash is invalid."))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function generateCertificatePublic(CertificatePublicRequest $request): Response{
        $this->validateHeaders($request);

        return $this->certificateService->generatePublicCertificate(CertificateServiceDTO::fromArray($request->validated()));
    }

    /**
     * @param CertificateListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get(
     *      path="/api/certificate/list",
     *      tags={"Certificates"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Certificates",
     *      description="Trainer, Manager and Director only see certificates of courses they supervise. Admin and Developer see all.",
     *      @OA\Parameter(name="user_id", in="query", required=false, @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="course_id", in="query", required=false, @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="supervisor_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="string", enum={"all"})}, example=10)),
     *      @OA\Parameter(name="created_at", in="query", required=false, @OA\Schema(type="array", @OA\Items(type="string", format="date"), minItems=2, maxItems=2)),
     *      @OA\Parameter(name="updated_at", in="query", required=false, @OA\Schema(type="array", @OA\Items(type="string", format="date"), minItems=2, maxItems=2)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"id","user_id","course_id","due_date","created_at","updated_at"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"asc","desc"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="array", @OA\Items(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="user", type="object"),
     *              @OA\Property(property="course", type="object"),
     *              @OA\Property(property="due_date", type="string", format="date-time", nullable=true, example="2027-01-01T00:00:00Z"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2026-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2026-01-01T00:00:00Z")
     *      )))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(CertificateListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = CertificateServiceDTO::fromArray($request->validated());
        return CertificateResource::collection($this->certificateService->list($dto));
    }

    /**
     * @param CertificateShowRequest $request
     * @param int $id
     * @return CertificateResource
     * @OA\Get(
     *      path="/api/certificate/{id}",
     *      tags={"Certificates"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Certificate",
     *      description="Only the course supervisor, Admin and Developer can view it.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="user", type="object"),
     *              @OA\Property(property="course", type="object"),
     *              @OA\Property(property="due_date", type="string", format="date-time", nullable=true, example="2027-01-01T00:00:00Z"),
     *              @OA\Property(property="created_at", type="string", format="date-time", example="2026-01-01T00:00:00Z"),
     *              @OA\Property(property="updated_at", type="string", format="date-time", example="2026-01-01T00:00:00Z")
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function show(CertificateShowRequest $request, int $id){
        $this->validateHeaders($request);
        return new CertificateResource($this->certificateService->show($id));
    }

    /**
     * @param CertificateUpdateRequest $request
     * @param int $id
     * @return CertificateResource
     * @OA\Patch(
     *      path="/api/certificate/{id}",
     *      tags={"Certificates"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Certificate",
     *      description="Only the course supervisor, Admin and Developer can update it. Only due_date can be changed.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="due_date", type="string", format="date-time", nullable=true, example="2027-01-01 00:00:00")
     *          )
     *      ),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="user", type="object"),
     *              @OA\Property(property="course", type="object"),
     *              @OA\Property(property="due_date", type="string", format="date-time", nullable=true, example="2027-01-01T00:00:00Z"),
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
    public function update(CertificateUpdateRequest $request, int $id): CertificateResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dto = CertificateServiceDTO::fromArray($request->validated());
        return new CertificateResource($this->certificateService->update($dto, $id));
    }

    /**
     * @param CertificateDeleteRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/certificate/{id}",
     *      tags={"Certificates"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Certificate",
     *      description="Soft delete. Only the course supervisor, Admin and Developer can delete it.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=204, description="Deleted", @OA\JsonContent(@OA\Property(property="message", type="string", example="Delete Success"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function delete(CertificateDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->certificateService->delete($id);
        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param CertificateRestoreRequest $request
     * @param int $id
     * @return CertificateResource
     * @OA\Post(
     *      path="/api/certificate/{id}/restore",
     *      tags={"Certificates"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Certificate",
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
     *              @OA\Property(property="message", type="string", example="Certificate 1 is not deleted.")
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
    public function restore(CertificateRestoreRequest $request, int $id): CertificateResource
    {
        $this->validateHeaders($request);

        return new CertificateResource($this->certificateService->restore($id));
    }
}
