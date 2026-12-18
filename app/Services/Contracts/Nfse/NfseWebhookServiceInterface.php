<?php

namespace App\Services\Contracts\Nfse;

use App\DTO\Response\Nfe\NfseCheckResponseDTO;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

interface NfseWebhookServiceInterface
{
    public function canceledWebhook(NfseWebhookServiceDTO $dtoService): void;
    public function issuedWebhook(NfseWebhookServiceDTO $dtoService): void;
    public function errorWebhook(NfseWebhookServiceDTO $dtoService): void;
    public function docReadyWebhook(NfseWebhookServiceDTO $dtoService): void;
}
