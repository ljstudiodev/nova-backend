<?php

namespace App\Http\Controllers\Implementation\Azure;

use App\Actions\Contracts\AzureBlobSubjectParserActionInterface;
use App\Enums\AzureBlobEventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\AzureBlobWebhook\AzureBlobWebhookRequest;
use App\Jobs\AzureBlobWebhookTriggeredJob;
use Illuminate\Http\JsonResponse;

class AzureBlobWebhookController extends Controller
{
    private AzureBlobSubjectParserActionInterface $azureSubjectParserAction;
    public function __construct(AzureBlobSubjectParserActionInterface $azureSubjectParserAction)
    {
        $this->azureSubjectParserAction = $azureSubjectParserAction;
    }

    /**
     * @OA\Post(
     *      path="/api/webhooks/azure-blob/{secret}",
     *      tags={"Webhooks"},
     *      summary="Azure Blob Storage Webhook",
     *      @OA\Parameter(name="secret", in="path", required=true, @OA\Schema(type="string", example="my-webhook-secret")),
     *      @OA\RequestBody(required=true, description="Lista de eventos no schema do Azure Event Grid (sempre um array, mesmo com um único evento). O evento de handshake Microsoft.EventGrid.SubscriptionValidationEvent traz data.validationCode em vez de contentType/contentLength.", @OA\JsonContent(
     *          type="array",
     *          @OA\Items(
     *              required={"eventType","data"},
     *              @OA\Property(property="eventType", type="string", enum={"Microsoft.Storage.BlobCreated","Microsoft.Storage.BlobDeleted","Microsoft.EventGrid.SubscriptionValidationEvent"}, example="Microsoft.Storage.BlobCreated"),
     *              @OA\Property(property="subject", type="string", nullable=true, example="/blobServices/default/containers/uploads/blobs/file.pdf"),
     *              @OA\Property(property="data", type="object",
     *                  @OA\Property(property="contentType", type="string", example="application/pdf"),
     *                  @OA\Property(property="contentLength", type="integer", nullable=true, example=102400),
     *                  @OA\Property(property="validationCode", type="string", description="Apenas no handshake", example="512d38b6-c7b8-40c8-89fe-f46f9e9622b6"),
     *                  @OA\Property(property="validationUrl", type="string", description="Apenas no handshake", example="https://rp-eastus2.eventgrid.azure.net:553/eventsubscriptions/x/validate?id=512d38b6")
     *              )
     *          )
     *      )),
     *      @OA\Response(response=200, description="Webhook processed. No handshake, retorna {validationResponse: <validationCode>}", @OA\JsonContent(@OA\Property(property="validationResponse", type="string", nullable=true, example="512d38b6-c7b8-40c8-89fe-f46f9e9622b6"))),
     *      @OA\Response(response=403, description="Invalid secret", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function azureBlobWebhookTriggered(AzureBlobWebhookRequest $request): JsonResponse
    {
        $this->validateHeaders($request, [], true);
        $this->validateNonEmptyBody($request);

        $events = $request->validated();

        if ($events[0]['eventType'] === AzureBlobEventType::BLOB_HANDSHAKE->value) {
            return response()->json(['validationResponse' => $events[0]['data']['validationCode']]);
        }

        foreach ($events as $event) {
            $dto = $this->azureSubjectParserAction->execute($event);
            AzureBlobWebhookTriggeredJob::dispatch($dto);
        }

        return response()->json(null);
    }
}
