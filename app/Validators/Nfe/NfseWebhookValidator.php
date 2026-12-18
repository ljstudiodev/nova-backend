<?php

namespace App\Validators\Nfe;

use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use App\Enums\NfseStatus;
use App\Enums\RulesToValidators\NfseActionValidators;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use Illuminate\Support\Facades\Validator;

class NfseWebhookValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[NfseWebhookValidators::ISSUED->value] = [
            'status' => 'required|in:' . NfseStatus::ISSUED->value,
            'invoice_id' => 'required|string|exists:nfes,invoice_id',
            'chNFSe' => 'required|string',
            'nNFSe' => 'required|string',
        ];
        $this->rules[NfseWebhookValidators::CANCELED->value] = [
            'status' => 'required|in:' . NfseStatus::CANCELED->value,
            'invoice_id' => 'required|exists:nfes,invoice_id',
            'numeroNfse' => 'required|string',
            'canceledAt' => 'required|date'
        ];
        $this->rules[NfseWebhookValidators::DOC_READY->value] = [
            'status' => 'required|in:' . NfseStatus::DOC_READY->value,
            'invoice_id' => 'required|exists:nfes,invoice_id',
            'xmlUrl' => 'required|url',
            'pdfUrl' => 'required|url',
            'cancelXmlUrl' => 'required|url',
            'cachedAt' => 'required|date',
        ];
        $this->rules[NfseWebhookValidators::ERROR->value] = [
            'status' => 'required|in:' . NfseStatus::ERROR->value,
            'invoice_id' => 'required|exists:nfes,invoice_id',
            'errorCode' => 'required|string',
            'errorMessage' => 'required|string',
        ];
    }

    public function validate(NfseWebhookServiceDTO $dto, NfseWebhookValidators|NfseActionValidators $validator): void
    {
        Validator::make($dto->toArray(), $this->rules[$validator->value])->validate();
    }
}
