<?php

namespace App\Jobs;

use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use App\Exceptions\NfseGatewayException;
use App\Services\Contracts\Nfse\NfseWebhookServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NfseDocReadyJob implements ShouldQueue
{
    use Queueable;
    private NfseWebhookServiceDTO $dto;
    public int $tries = 3;
    public array $backoff = [10, 30, 90];

    /**
     * Create a new job instance.
     */
    public function __construct(NfseWebhookServiceDTO $dto){
        $this->dto = $dto;
    }

    /**
     * Execute the job.
     */
    public function handle(NfseWebhookServiceInterface $nfeService): void
    {
        try {
            $nfeService->docReadyWebhook($this->dto);
        } catch (NfseGatewayException $e) {
            if ($e->getStatusCode() < 500) {
                $this->fail($e);
                return;
            }
            throw $e;
        }
    }
}
