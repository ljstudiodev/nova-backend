<?php

namespace App\Http\Controllers\Implementation\Payment;

use App\DTO\Service\PaymentServiceDTO;
use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentOffline\PaymentInvoiceRequest;
use App\Http\Requests\PaymentOffline\PaymentPixRequest;
use App\Http\Resources\PaymentResponseResource;
use App\Services\Contracts\Payment\PaymentOfflineServiceInterface;

class PaymentOfflineController extends Controller
{
    /**
     * Chaves de enum que o PaymentServiceDTO::fromArray() sempre tenta resolver via tryFrom().
     * Garantimos que existam (vazias se ausentes) para que tryFrom('') retorne null sem erro.
     */
    private PaymentOfflineServiceInterface $paymentOfflineService;
    public function __construct(PaymentOfflineServiceInterface $paymentOfflineService){
        $this->paymentOfflineService = $paymentOfflineService;
    }

    /**
     * @OA\Post(
     *      path="/api/payments/invoice",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Generate a boleto for a course",
     *      description="O valor vem do preço do curso. Usuários que não são Admin ou Developer só geram para si.",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"course_id"},
     *          @OA\Property(property="course_id", type="integer", example=1),
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="billing_address", type="object",
     *              @OA\Property(property="street", type="string", example="Av. Brasil"),
     *              @OA\Property(property="number", type="string", example="1000"),
     *              @OA\Property(property="complement", type="string", example="Sala 1"),
     *              @OA\Property(property="district", type="string", example="Sao Geraldo"),
     *              @OA\Property(property="city", type="string", example="Porto Alegre"),
     *              @OA\Property(property="state", type="string", example="RS"),
     *              @OA\Property(property="country", type="string", example="BRA"),
     *              @OA\Property(property="postal_code", type="string", example="90230060")
     *          )
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object"))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Boleto was refused by the gateway"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function invoice(PaymentInvoiceRequest $request): PaymentResponseResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentServiceDTO::fromArray($request->validated());
        $payment = $this->paymentOfflineService->invoice($dtoService);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->id
        ]);
        return new PaymentResponseResource($payment);
    }

    /**
     * @OA\Post(
     *      path="/api/payments/pix",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Generate a PIX for a course",
     *      description="O valor vem do preço do curso. Usuários que não são Admin ou Developer só geram para si. O curso é liberado quando o pagamento for aprovado.",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"course_id"},
     *          @OA\Property(property="course_id", type="integer", example=1),
     *          @OA\Property(property="user_id", type="integer", example=1)
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="pix_copy_paste", type="string", example="00020101021226..."),
     *          @OA\Property(property="due_date", type="string", format="date-time")
     *      ))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="PIX was refused by the gateway"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function pix(PaymentPixRequest $request): PaymentResponseResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentServiceDTO::fromArray($request->validated());
        $payment = $this->paymentOfflineService->pix($dtoService);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->id
        ]);
        return new PaymentResponseResource($payment);
    }

}
