<?php

namespace App\Http\Controllers\Implementation\Azure;

use App\Actions\Implementation\AzureActions\AzureBlobGetSasUrlGeneratorAction;
use App\Actions\Implementation\AzureActions\AzureBlobSasCreateUrlGeneratorAction;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\AzureBlobSignedPermissions;
use App\Http\Controllers\Controller;
use App\Http\Requests\AzureSasGenerator\DeleteBlobRequest;
use App\Http\Requests\AzureSasGenerator\ReadBlobRequest;
use App\Http\Requests\AzureSasGenerator\UploadAttachmentRequest;
use App\Http\Requests\AzureSasGenerator\UploadIconRequest;
use App\Http\Requests\AzureSasGenerator\UploadImageRequest;
use App\Http\Requests\AzureSasGenerator\UploadVideoIntroRequest;
use App\Http\Requests\AzureSasGenerator\UploadVideoRequest;
use App\Http\Resources\AzureBlobSasResource;
use App\Services\Contracts\Azure\AzureBlobSasGeneratorServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AzureBlobSasGeneratorController extends Controller
{
    private AzureBlobSasGeneratorServiceInterface $azureBlobService;
    public function __construct(AzureBlobSasGeneratorServiceInterface $azureBlobService){
        $this->azureBlobService = $azureBlobService;
    }

    /**
     * @OA\Post(
     *      path="/api/azure-sas-validator/attachment",
     *      tags={"Azure Blob"},
     *      security={{"bearerAuth":{}}},
     *      summary="Validate and get SAS token for attachment upload",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"mime","extension","origin","origin_id","input_alias","quantity"},
     *          @OA\Property(property="mime", type="string", enum={"application/pdf","application/zip"}, example="application/pdf"),
     *          @OA\Property(property="extension", type="string", enum={"pdf","zip"}, example="pdf"),
     *          @OA\Property(property="size", type="integer", example=1024),
     *          @OA\Property(property="origin", type="string", enum={"lessons","lesson_attachments"}, example="lesson_attachments"),
     *          @OA\Property(property="origin_id", type="integer", example=1),
     *          @OA\Property(property="input_alias", type="string", example="attachments"),
     *          @OA\Property(property="quantity", type="integer", example=1)
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="sas_url", type="string", example="https://storage.blob.core.windows.net/..."),
     *          @OA\Property(property="blob_name", type="string", example="files/attachment.pdf")
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function validateBeforeUploadAttachment(UploadAttachmentRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge(
            $request->validated(),
            [
                'sas_permission' => AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value,
                'generator_action' => AzureBlobSasCreateUrlGeneratorAction::class
            ]
        ));

        return AzureBlobSasResource::collection($this->azureBlobService->validateBeforeUploadAttachment($dto));
    }

    /**
     * @OA\Post(
     *      path="/api/azure-sas-validator/image",
     *      tags={"Azure Blob"},
     *      security={{"bearerAuth":{}}},
     *      summary="Validate and get SAS token for image upload",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"mime","extension","origin","origin_id","input_alias"},
     *          @OA\Property(property="mime", type="string", enum={"image/jpeg","image/png","image/svg+xml"}, example="image/jpeg"),
     *          @OA\Property(property="extension", type="string", enum={"jpeg","jpg","png","svg"}, example="jpg"),
     *          @OA\Property(property="size", type="integer", example=512),
     *          @OA\Property(property="origin", type="string", enum={"entities","newsletters","tenants","lessons","courses"}, example="entities"),
     *          @OA\Property(property="origin_id", type="integer", example=1),
     *          @OA\Property(property="input_alias", type="string", example="logo")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="sas_url", type="string", example="https://storage.blob.core.windows.net/..."),
     *          @OA\Property(property="blob_name", type="string", example="images/logo.jpg")
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function validateBeforeUploadImage(UploadImageRequest $request): AzureBlobSasResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge(
            $request->validated(),
            [
                'sas_permission' => AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value,
                'generator_action' => AzureBlobSasCreateUrlGeneratorAction::class
            ]
        ));

        return new AzureBlobSasResource($this->azureBlobService->validateBeforeUploadImage($dto));
    }

    /**
     * @OA\Post(
     *      path="/api/azure-sas-validator/video",
     *      tags={"Azure Blob"},
     *      security={{"bearerAuth":{}}},
     *      summary="Validate and get SAS token for video upload",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"mime","extension","origin","origin_id","input_alias"},
     *          @OA\Property(property="mime", type="string", enum={"video/mp4"}, example="video/mp4"),
     *          @OA\Property(property="extension", type="string", enum={"mp4"}, example="mp4"),
     *          @OA\Property(property="size", type="integer", example=102400),
     *          @OA\Property(property="origin", type="string", enum={"lessons"}, example="lessons"),
     *          @OA\Property(property="origin_id", type="integer", example=1),
     *          @OA\Property(property="input_alias", type="string", example="video")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="sas_url", type="string", example="https://storage.blob.core.windows.net/..."),
     *          @OA\Property(property="blob_name", type="string", example="videos/lesson.mp4")
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function validateBeforeUploadVideo(UploadVideoRequest $request): AzureBlobSasResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge(
            $request->validated(),
            [
                'sas_permission' => AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value,
                'generator_action' => AzureBlobSasCreateUrlGeneratorAction::class
            ]
        ));

        $result = $this->azureBlobService->validateBeforeUploadVideo($dto);

        return new AzureBlobSasResource($result);
    }

    /**
     * @OA\Post(
     *      path="/api/azure-sas-validator/video-intro",
     *      tags={"Azure Blob"},
     *      security={{"bearerAuth":{}}},
     *      summary="Validate and get SAS token for video intro (vinheta) upload - courses and tenants only",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"mime","extension","origin","origin_id","input_alias"},
     *          @OA\Property(property="mime", type="string", enum={"video/mp4"}, example="video/mp4"),
     *          @OA\Property(property="extension", type="string", enum={"mp4"}, example="mp4"),
     *          @OA\Property(property="size", type="integer", example=102400),
     *          @OA\Property(property="origin", type="string", enum={"courses","tenants"}, example="courses"),
     *          @OA\Property(property="origin_id", type="integer", example=1),
     *          @OA\Property(property="input_alias", type="string", example="video_intro")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="sas_url", type="string", example="https://storage.blob.core.windows.net/..."),
     *          @OA\Property(property="blob_name", type="string", example="courses/1/video_intro_2026-01-01-10-00-00.mp4")
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function validateBeforeUploadVideoIntro(UploadVideoIntroRequest $request): AzureBlobSasResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge(
            $request->validated(),
            [
                'sas_permission' => AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value,
                'generator_action' => AzureBlobSasCreateUrlGeneratorAction::class
            ]
        ));

        $result = $this->azureBlobService->validateBeforeUploadVideoIntro($dto);

        return new AzureBlobSasResource($result);
    }


    /**
     * @OA\Post(
     *      path="/api/azure-sas-validator/icon",
     *      tags={"Azure Blob"},
     *      security={{"bearerAuth":{}}},
     *      summary="Validate and get SAS token for icon upload (tenants only)",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"mime","extension","origin","origin_id","input_alias"},
     *          @OA\Property(property="mime", type="string", enum={"image/x-icon","image/vnd.microsoft.icon"}, example="image/x-icon"),
     *          @OA\Property(property="extension", type="string", enum={"ico"}, example="ico"),
     *          @OA\Property(property="size", type="integer", example=1024),
     *          @OA\Property(property="origin", type="string", enum={"tenants"}, example="tenants"),
     *          @OA\Property(property="origin_id", type="integer", example=1),
     *          @OA\Property(property="input_alias", type="string", example="icon")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="sas_url", type="string", example="https://storage.blob.core.windows.net/..."),
     *          @OA\Property(property="blob_name", type="string", example="tenants/1/icon_2026-01-01-10-00-00.ico")
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function validateBeforeUploadIcon(UploadIconRequest $request): AzureBlobSasResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge(
            $request->validated(),
            [
                'sas_permission' => AzureBlobSignedPermissions::CREATION->value.AzureBlobSignedPermissions::WRITE->value,
                'generator_action' => AzureBlobSasCreateUrlGeneratorAction::class
            ]
        ));

        $result = $this->azureBlobService->validateBeforeUploadIcon($dto);

        return new AzureBlobSasResource($result);
    }

    /**
     * @OA\Post(
     *      path="/api/azure-sas-validator/read",
     *      tags={"Azure Blob"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get a read-only SAS URL for an already uploaded blob (alias: video for lessons, attachments for lesson_attachments, video_intro for courses/tenants)",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"origin","origin_id","input_alias"},
     *          @OA\Property(property="origin", type="string", enum={"lessons","lesson_attachments","courses","tenants"}, example="lessons"),
     *          @OA\Property(property="origin_id", type="integer", example=1),
     *          @OA\Property(property="input_alias", type="string", example="video")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="readUrl", type="string", example="https://storage.blob.core.windows.net/..."),
     *          @OA\Property(property="blobPath", type="string", example="lessons/1/video_2026-01-01-10-00-00.mp4")
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function validateBeforeReadBlob(ReadBlobRequest $request): AzureBlobSasResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge(
            $request->validated(),
            [
                'sas_permission' => AzureBlobSignedPermissions::READ->value,
                'generator_action' => AzureBlobGetSasUrlGeneratorAction::class
            ]
        ));

        return new AzureBlobSasResource($this->azureBlobService->validateBeforeReadBlob($dto));
    }

    /**
     * @OA\Post(
     *      path="/api/azure-sas-validator/delete",
     *      tags={"Azure Blob"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get a delete-only SAS URL for an already uploaded blob",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"origin","origin_id","input_alias"},
     *          @OA\Property(property="origin", type="string", enum={"entities","tenants","lessons","lesson_attachments","newsletters","courses"}, example="courses"),
     *          @OA\Property(property="origin_id", type="integer", example=1),
     *          @OA\Property(property="origin_children", type="string", nullable=true, enum={"lesson_attachments"}, description="Apenas quando origin = lesson_attachments"),
     *          @OA\Property(property="input_alias", type="string", enum={"attachments","icon","logo","media","thumbnail","video","video_intro"}, example="thumbnail")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="responseUrl", type="string", example="https://storage.blob.core.windows.net/...?sas-token"),
     *          @OA\Property(property="blobPath", type="string", example="courses/1/thumbnail_2026-01-01-10-00-00.png"),
     *          @OA\Property(property="expiresAt", type="string", example="2026-01-01T11:00:00.000000Z")
     *      )),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Blob not found or does not belong to the record", @OA\JsonContent(@OA\Property(property="message", type="string", example="Blob does not belong to this record."))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function validateBeforeDeleteBlob(DeleteBlobRequest $request): AzureBlobSasResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = AzureSasGeneratorServiceDTO::fromArray(array_merge(
            $request->validated(),
            [
                'sas_permission' => AzureBlobSignedPermissions::DELETION->value,
                'generator_action' => AzureBlobGetSasUrlGeneratorAction::class
            ]
        ));

        return new AzureBlobSasResource($this->azureBlobService->validateBeforeDeleteBlob($dto));
    }
}
