<?php

namespace App\Http\Controllers\Implementation\Payment;

use App\DTO\Service\PaymentServiceDTO;
use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentCard\PaymentAdjustmentRequest;
use App\Http\Requests\PaymentCard\PaymentCaptureRequest;
use App\Http\Requests\PaymentCard\PaymentCreateAuthorizationRequest;
use App\Http\Resources\PaymentResponseResource;
use App\Services\Contracts\Payment\PaymentCardServiceInterface;

class PaymentCardController extends Controller
{
    /**
     * Chaves de enum que o PaymentServiceDTO::fromArray() sempre tenta resolver via tryFrom().
     * Garantimos que existam (vazias se ausentes) para que tryFrom('') retorne null sem erro.
     */
    private PaymentCardServiceInterface $paymentCardService;
    public function __construct(PaymentCardServiceInterface $paymentCardService){
        $this->paymentCardService = $paymentCardService;
    }

    /**
     * @OA\Post(
     *      path="/api/payments/create",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Payment",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"user_id","course_id","payment_method"},
     *          @OA\Property(property="user_id", type="integer", example=1),
     *          @OA\Property(property="course_id", type="integer", example=1),
     *          @OA\Property(property="payment_method", type="string", enum={"CREDIT","DEBIT"}, example="CREDIT")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="transaction_id", type="string", example="txn_abc123"),
     *          @OA\Property(property="payment_method", type="string", example="CREDIT"),
     *          @OA\Property(property="status", type="string", example="PENDING"),
     *          @OA\Property(property="api_request", type="string", nullable=true),
     *          @OA\Property(property="pix_qr_code_image", type="string", nullable=true),
     *          @OA\Property(property="pix_copy_paste", type="string", nullable=true),
     *          @OA\Property(property="slip_bar_code", type="string", nullable=true),
     *          @OA\Property(property="slip_pdf_url", type="string", nullable=true),
     *          @OA\Property(property="due_date", type="string", format="date-time", nullable=true),
     *          @OA\Property(property="card_brand", type="string", nullable=true),
     *          @OA\Property(property="card_last_digits", type="string", nullable=true),
     *          @OA\Property(property="installments", type="string", nullable=true),
     *          @OA\Property(property="gateway_raw_response", type="object", nullable=true)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function createAuthorization(PaymentCreateAuthorizationRequest $request): PaymentResponseResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentServiceDTO::fromArray($request->validated());
        $payment = $this->paymentCardService->createAuthorization($dtoService);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->id
        ]);
        return new PaymentResponseResource($payment);
    }

    /**
     * @OA\Patch(
     *      path="/api/payments/{id}",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Adjust a pre-authorized payment",
     *      description="Altera o valor de um pagamento CREDIT_PRE_AUTHORIZATION na Getnet. Somente Admin e Developer.",
     *      @OA\Parameter(name="id", in="path", required=true, description="ID do pagamento", @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"value_paid"},
     *          @OA\Property(property="value_paid", type="integer", description="Valor em centavos", example=9005)
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object"))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Payment adjustment was refused by the gateway"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function adjustment(PaymentAdjustmentRequest $request, int $id): PaymentResponseResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentServiceDTO::fromArray($request->validated());
        $payment = $this->paymentCardService->adjustment($dtoService, $id);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::UPDATE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->id
        ]);
        return new PaymentResponseResource($payment);
    }

    /**
     * @OA\Post(
     *      path="/api/payments/{id}/capture",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Capture an authorized payment",
     *      description="Captura na Getnet um pagamento AUTHORIZED, total ou parcialmente. Somente Admin e Developer.",
     *      @OA\Parameter(name="id", in="path", required=true, description="ID do pagamento", @OA\Schema(type="integer", example=1)),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"value_paid"},
     *          @OA\Property(property="value_paid", type="integer", description="Valor em centavos, até o autorizado", example=8900)
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object"))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Payment capture was refused by the gateway"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function capture(PaymentCaptureRequest $request, int $id): PaymentResponseResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentServiceDTO::fromArray($request->validated());
        $payment = $this->paymentCardService->capture($dtoService, $id);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::UPDATE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->id
        ]);
        return new PaymentResponseResource($payment);
    }

}
