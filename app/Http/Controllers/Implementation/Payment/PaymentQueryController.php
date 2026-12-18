<?php

namespace App\Http\Controllers\Implementation\Payment;

use App\DTO\Service\PaymentServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentQuery\PaymentListRequest;
use App\Http\Requests\PaymentQuery\PaymentShowByIdempotencyKeyRequest;
use App\Http\Requests\PaymentQuery\PaymentShowRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\PaymentResponseResource;
use App\Services\Contracts\Payment\PaymentQueryServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentQueryController extends Controller
{
    /**
     * Chaves de enum que o PaymentServiceDTO::fromArray() sempre tenta resolver via tryFrom().
     * Garantimos que existam (vazias se ausentes) para que tryFrom('') retorne null sem erro.
     */
    private PaymentQueryServiceInterface $paymentQueryService;
    public function __construct(PaymentQueryServiceInterface $paymentQueryService){
        $this->paymentQueryService = $paymentQueryService;
    }

    /**
     * @OA\Get(
     *      path="/api/payments/list",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Payments",
     *      @OA\Parameter(name="user_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="course_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="transaction_id", in="query", required=false, @OA\Schema(type="string", example="txn_abc123")),
     *      @OA\Parameter(name="payment_method", in="query", required=false, @OA\Schema(type="string", enum={"CREDIT","DEBIT","CREDIT_AUTHORIZATION","CREDIT_PRE_AUTHORIZATION","INSTANT_TRANSFER","INSTANT_TRANSFER_PREAUTH","BOLETO","FREE"})),
     *      @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string", enum={"AUTHORIZED","APPROVED","CAPTURED","DENIED","ERROR","CANCELED","REFUNDED","PENDING","REGISTERED","PAID"})),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"user_id","course_id","payment_method","value_paid","created_at","updated_at"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="array", @OA\Items(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="transaction_id", type="string", example="txn_abc123"),
     *          @OA\Property(property="payment_method", type="string", example="CREDIT"),
     *          @OA\Property(property="status", type="string", example="APPROVED"),
     *          @OA\Property(property="value_paid", type="integer", example=1000),
     *          @OA\Property(property="created_at", type="string", format="date-time"),
     *          @OA\Property(property="user", type="object"),
     *          @OA\Property(property="course", type="object")
     *      )))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(PaymentListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $dtoService = PaymentServiceDTO::fromArray($request->validated());
        return PaymentResource::collection($this->paymentQueryService->list($dtoService));
    }

    /**
     * @OA\Get(
     *      path="/api/payments/{transaction_id}",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Payment",
     *      @OA\Parameter(name="transaction_id", in="path", required=true, @OA\Schema(type="string", example="txn_abc123")),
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
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function showByTransaction(PaymentShowRequest $request, int $id): PaymentResponseResource{
        $this->validateHeaders($request);
        return new PaymentResponseResource($this->paymentQueryService->showByTransaction($id));
    }

    /**
     * @OA\Get(
     *      path="/api/payments/idempotency/{idempotency_key}",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Payment history by idempotency key",
     *      description="Consulta o histórico da transação na Getnet pela chave de idempotência informada. Somente leitura: não altera o pagamento. O campo status é o gravado no pagamento; o do histórico vem em gateway_raw_response.status. card_brand, card_last_digits e installments sempre voltam nulos.",
     *      @OA\Parameter(name="idempotency_key", in="path", required=true, description="Chave de idempotência da criação ou do cancelamento", @OA\Schema(type="string", format="uuid")),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="transaction_id", type="string", example="288e511f-5b54-4b5c-83c7-9cdd5c697c0e"),
     *          @OA\Property(property="payment_method", type="string", example="CREDIT"),
     *          @OA\Property(property="status", type="string", example="APPROVED"),
     *          @OA\Property(property="api_request", type="string", nullable=true),
     *          @OA\Property(property="value_paid", type="integer", example=9005),
     *          @OA\Property(property="card_brand", type="string", nullable=true),
     *          @OA\Property(property="card_last_digits", type="string", nullable=true),
     *          @OA\Property(property="installments", type="string", nullable=true),
     *          @OA\Property(property="gateway_raw_response", type="object", nullable=true,
     *              @OA\Property(property="rel", type="string", nullable=true),
     *              @OA\Property(property="idempotency_key", type="string", format="uuid"),
     *              @OA\Property(property="registered_at", type="string", format="date-time", nullable=true),
     *              @OA\Property(property="items", type="array", @OA\Items(type="object")),
     *              @OA\Property(property="payment_id", type="string", nullable=true),
     *              @OA\Property(property="status", type="string", example="APPROVED")
     *          )
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function showByIdempotencyKey(PaymentShowByIdempotencyKeyRequest $request, string $idempotency_key): PaymentResponseResource{
        $this->validateHeaders($request);
        return new PaymentResponseResource($this->paymentQueryService->showByIdempotencyKey($idempotency_key));
    }
}
