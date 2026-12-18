<?php

namespace App\Jobs;

use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use App\Services\Contracts\Azure\AzureBlobWebhookServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;


class AzureBlobWebhookTriggeredJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private AzureBlobWebhookServiceDTO $dto;

    /**
     * Create a new job instance.
     */
    public function __construct(AzureBlobWebhookServiceDTO $dto){
        $this->dto = $dto;
    }

    /**
     * Execute the job.
     */
    public function handle(AzureBlobWebhookServiceInterface $azureBlobWebhookService): void
    {
        $azureBlobWebhookService->handler($this->dto);
    }
}
