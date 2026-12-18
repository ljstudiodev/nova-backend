<?php

namespace App\Jobs;

use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\Payment\PaymentStatus;
use App\Exceptions\NfseGatewayException;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Contracts\Nfse\NfseServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NfseQueueJob implements ShouldQueue
{
    use Queueable;

    private NfseServiceDTO $dto;
    public int $tries = 3;
    public array $backoff = [10, 30, 90];
    /**
     * Create a new job instance.
     */
    public function __construct(NfseServiceDTO $dto){
        $this->dto = $dto;
    }

    /**
     * Execute the job.
     */
    public function handle(NfseServiceInterface $nfeService, PaymentRepositoryInterface $paymentRepository): void
    {
        // o pagamento pode ter sido cancelado enquanto a nota esperava na fila
        $payment = $paymentRepository->getPaymentById((int) $this->dto->payment_id);

        if (in_array($payment->status, [PaymentStatus::CANCELED, PaymentStatus::REFUNDED], true)){
            return;
        }

        try {
            $nfeService->queue($this->dto);
        } catch (NfseGatewayException $e) {
            if ($e->getStatusCode() < 500) {
                $this->fail($e);
                return;
            }
            throw $e;
        }
    }
}
