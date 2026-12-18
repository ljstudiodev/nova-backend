<?php

namespace App\Actions\Implementation\NfeActions;

use App\Actions\Contracts\NfseActionInterface;
use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;
use App\DTO\Response\Nfe\NfseCreateResponseDTO;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\RulesToValidators\NfseActionValidators;
use App\Exceptions\NfseGatewayException;
use App\Validators\Nfe\NfseApiResponseValidator;
use Illuminate\Support\Facades\Http;

class NfseCreateApiAction implements NfseActionInterface
{

    private NfseApiResponseValidator $validator;
    public function __construct(NfseApiResponseValidator $validator){
        $this->validator = $validator;
    }

    public function execute(NfseServiceDTO $dto) : NfseResponseDTOInterface
    {
        $body = [
            'tomador' => [],
            'servico' => [],
            'valores' => []
        ];

        strlen($dto->doc) == 14 ? $body['tomador']['cnpj'] = $dto->doc : $body['tomador']['cpf'] = $dto->doc;
        $body['tomador']['nome'] = $dto->name;
        $body['servico']['descricao'] = $dto->description;
        $body['valores']['total'] = $dto->value;
        $body['servico']['aliquota'] = $dto->tax;

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'x-api-key' => config('services.notaas.key')
        ])
        ->post('https://platform.notaas.com.br/api/v1/emitir', $body);

        if ($response->failed()){
            throw new NfseGatewayException($response->json('error') ?? $response->body(), $response->status());
        }

        $dtoResponse = NfseCreateResponseDTO::fromResponse($response->object() ?? new \stdClass());

        $this->validator->validate($dtoResponse, NfseActionValidators::QUEUE);
        return $dtoResponse;
    }
}
