<?php

namespace App\Jobs;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;
use App\Services\Contracts\Azure\AzureBlobDeleteServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AzureBlobDeleteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private AzureBlobDeleteServiceDTO $dto;

    /**
     * Create a new job instance.
     */
    public function __construct(AzureBlobDeleteServiceDTO $dto)
    {
        $this->dto = $dto;
    }

    /**
     * Execute the job.
     */
    public function handle(AzureBlobDeleteServiceInterface $azureBlobDeleteService): void
    {
        $azureBlobDeleteService->handler($this->dto);
    }
}
