<?php

namespace App\Http\Controllers\Implementation\Payment;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhook\PaymentWebhookNotificationRequest;
use App\Jobs\PaymentWebhookNotificationJob;
use Illuminate\Http\Response;

/**
 * @OA\SecurityScheme(securityScheme="basicAuth", type="http", scheme="basic")
 */
class PaymentWebhookNotificationController extends Controller
{
    /**
     * @OA\Post(
     *      path="/api/webhooks/getnet",
     *      tags={"Payment Webhooks"},
     *      security={{"basicAuth":{}}},
     *      summary="Receive a Getnet payment notification",
     *      description="Chamado pela Getnet com o Basic Auth da inscrição. Responde na hora; o status do pagamento é consultado em fila.",
     *      @OA\RequestBody(required=true, @OA\JsonContent(@OA\Property(property="payment_id", type="string", format="uuid"))),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function receive(PaymentWebhookNotificationRequest $request): Response{
        $paymentId = $request->validated('payment_id');

        if (filled($paymentId)) {
            PaymentWebhookNotificationJob::dispatch($paymentId);
        }

        return response()->noContent();
    }
}
