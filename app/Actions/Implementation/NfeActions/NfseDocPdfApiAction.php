<?php

namespace App\Actions\Implementation\NfeActions;

use App\Actions\Contracts\NfseActionInterface;
use App\DTO\Response\Nfe\NfseGetDocResponseDTO;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\RulesToValidators\NfseActionValidators;
use App\Exceptions\NfseGatewayException;
use App\Validators\Nfe\NfseApiResponseValidator;
use Illuminate\Support\Facades\Http;

class NfseDocPdfApiAction implements NfseActionInterface
{
    private NfseApiResponseValidator $validator;
    public function __construct(NfseApiResponseValidator $validator){
        $this->validator = $validator;
    }

    public function execute(NfseServiceDTO $dto): NfseGetDocResponseDTO
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-api-key' => config('services.notaas.key')
        ])
            ->get("https://platform.notaas.com.br/api/v1/invoices/{$dto->invoice_id}/pdf");

        if ($response->failed()){
            throw new NfseGatewayException($response->json('error') ?? $response->body(), $response->status());
        }

        $dtoResponse = NfseGetDocResponseDTO::fromResponse((object) ['docBin' => $response->body()]);

        $this->validator->validate($dtoResponse, NfseActionValidators::DOC);

        return $dtoResponse;
    }
}
