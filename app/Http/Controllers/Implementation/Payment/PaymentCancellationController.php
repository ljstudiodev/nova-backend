<?php

namespace App\Http\Controllers\Implementation\Payment;

use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentCancellation\PaymentCancelRequest;
use App\Services\Contracts\Payment\PaymentCancellationServiceInterface;
use Illuminate\Http\JsonResponse;

class PaymentCancellationController extends Controller
{
    private PaymentCancellationServiceInterface $paymentCancellationService;
    public function __construct(
        PaymentCancellationServiceInterface $paymentService,
    ){
        $this->paymentCancellationService = $paymentService;
    }

    /**
     * @OA\Post(
     *      path="/api/payments/{transaction_id}",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Cancel Payment",
     *      @OA\Parameter(name="transaction_id", in="path", required=true, @OA\Schema(type="string", example="txn_abc123")),
     *      @OA\Response(response=204, description="No Content"),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function cancel(PaymentCancelRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $payment = $this->paymentCancellationService->cancel($id);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::DELETE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->id
        ]);
        return response()->json(['message' => 'Cancel Success'], 204);
    }
}
