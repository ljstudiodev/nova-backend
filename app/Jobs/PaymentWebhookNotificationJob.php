<?php

namespace App\Jobs;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/** A notificação só avisa que algo mudou: o status aplicado é o da consulta do pagamento. */
class PaymentWebhookNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [10, 30, 90];

    public function __construct(public readonly string $transactionId){}

    public function handle(PaymentRepositoryInterface $repository, PaymentRecordManagementActionInterface $action): void
    {
        $payment = $repository->getPaymentByTransactionId($this->transactionId);

        if ($payment === null) {
            // a notificação pode chegar antes de gravarmos o transaction_id da cobrança
            if ($this->attempts() < $this->tries) {
                $this->release(30);
                return;
            }

            Log::warning('Getnet notification for an unknown payment', ['payment_id' => $this->transactionId]);
            return;
        }

        $action->getTransaction($payment);
    }
}
