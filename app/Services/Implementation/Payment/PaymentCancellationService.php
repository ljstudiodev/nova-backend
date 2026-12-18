<?php

namespace App\Services\Implementation\Payment;

use App\Actions\Contracts\PaymentsActionInterface;
use App\Actions\Implementation\PaymentActions\PaymentRevokeAccessAction;
use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\DTO\Service\Payment\PaymentCancelServiceDTO;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Contracts\Payment\PaymentCancellationServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class PaymentCancellationService implements PaymentCancellationServiceInterface
{
    private PaymentRepositoryInterface $paymentRepository;
    private PaymentsActionInterface $paymentsAction;
    private PaymentRevokeAccessAction $paymentRevokeAccessAction;

    public function __construct(
        PaymentRepositoryInterface $paymentRepository,
        PaymentsActionInterface $paymentsAction,
        PaymentRevokeAccessAction $paymentRevokeAccessAction
    ){
        $this->paymentRepository = $paymentRepository;
        $this->paymentsAction = $paymentsAction;
        $this->paymentRevokeAccessAction = $paymentRevokeAccessAction;
    }

    /**
     * @param int $id
     * @return Payment
     */
    public function cancel(int $id): Payment
    {
        $payment = $this->paymentRepository->getPaymentById($id);

        if ($payment->payment_method === PaymentMethod::FREE) {
            throw new BadRequestHttpException("Payment Method cannot be cancelled");
        }

        if (in_array($payment->status, [PaymentStatus::CANCELED, PaymentStatus::REFUNDED, PaymentStatus::DENIED], true)) {
            throw new BadRequestHttpException("Payment cannot be cancelled in its current status");
        }

        if ($payment->payment_method === PaymentMethod::BOLETO && $payment->status === PaymentStatus::PAID) {
            throw new BadRequestHttpException("A paid boleto cannot be cancelled by the gateway");
        }

        // PIX ainda não pago não tem valor a estornar
        $unpaidPix = $payment->payment_method === PaymentMethod::INSTANT_TRANSFER && $payment->status === PaymentStatus::PENDING;

        // sem transaction_id não há o que cancelar na Getnet; boleto não tem endpoint de cancelamento
        if ($payment->transaction_id === null || $payment->payment_method === PaymentMethod::BOLETO || $unpaidPix) {
            $this->applyCancellation($payment, PaymentStatus::CANCELED);

            return $payment;
        }

        $this->applyCancellation($payment, $this->cancelOnGateway($payment));

        return $payment;
    }

    /**
     * Cancelamento total (sem amount). A chave é gravada antes da chamada: sem resposta definitiva,
     * a próxima tentativa reusa a mesma; após uma recusa, ela é descartada.
     */
    private function cancelOnGateway(Payment $payment): PaymentStatus
    {
        $key = $payment->key_cancel;

        if ($key === null) {
            $key = (string) Str::uuid();
            $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray(['key_cancel' => $key]));
        }

        $dtoResponse = $this->paymentsAction->cancel(PaymentCancelServiceDTO::fromArray([
            'idempotency_key' => $key,
            'transaction_id' => $payment->transaction_id,
            'payment_method' => $this->cancelPaymentMethod($payment->payment_method),
        ]));

        $status = PaymentStatus::from($dtoResponse->status);

        if (! in_array($status, [PaymentStatus::CANCELED, PaymentStatus::REFUNDED], true)) {
            Log::warning('Getnet refused the payment cancellation', [
                'payment_id' => $payment->id,
                'key_cancel' => $key,
                'status' => $dtoResponse->status,
                'reason_code' => $dtoResponse->reason_code,
                'reason_message' => $dtoResponse->reason_message,
            ]);
            $this->paymentRepository->clearCancelKey($payment);

            throw new BadRequestHttpException("Payment cancellation was refused by the gateway");
        }

        return $status;
    }

    /** O endpoint de cancelamento chama de PIX o que os demais chamam de INSTANT_TRANSFER. */
    private function cancelPaymentMethod(PaymentMethod $method): string
    {
        return match ($method) {
            PaymentMethod::INSTANT_TRANSFER, PaymentMethod::INSTANT_TRANSFER_PREAUTH => 'PIX',
            default => $method->value,
        };
    }

    private function applyCancellation(Payment $payment, PaymentStatus $status): void
    {
        DB::transaction(function () use ($payment, $status) {
            $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
                'status' => $status->value,
            ]));

            $this->paymentRevokeAccessAction->execute($payment);
        });
    }
}
