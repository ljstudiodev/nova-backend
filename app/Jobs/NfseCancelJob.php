<?php

namespace App\Jobs;

use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Exceptions\NfseGatewayException;
use App\Services\Contracts\Nfse\NfseServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NfseCancelJob implements ShouldQueue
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
    public function handle(NfseServiceInterface $nfeService): void
    {
        try {
            $nfeService->cancel($this->dto);
        } catch (NfseGatewayException $e) {
            if ($e->getStatusCode() < 500) {
                $this->fail($e);
                return;
            }
            throw $e;
        }
    }
}
