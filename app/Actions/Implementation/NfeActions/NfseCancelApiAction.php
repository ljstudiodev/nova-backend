<?php

namespace App\Actions\Implementation\NfeActions;

use App\Actions\Contracts\NfseActionInterface;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Exceptions\NfseGatewayException;
use Illuminate\Support\Facades\Http;

class NfseCancelApiAction implements NfseActionInterface
{
    public function execute(NfseServiceDTO $dto): null
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-api-key' => config('services.notaas.key')
        ])
            ->post("https://platform.notaas.com.br/api/v1/cancelar", [
                'invoiceId' => $dto->invoice_id
            ]);

        if ($response->failed()){
            throw new NfseGatewayException($response->json('error') ?? $response->body(), $response->status());
        }

        return null;
    }
}
