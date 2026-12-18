<?php

namespace App\Validators\Azure;


use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use App\Enums\AllowedMimeTypes;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobEventType;
use App\Enums\AzureBlobOriginRequest;
use App\Rules\AzureBlobRules\AzureBlobInputAliasIsValidColumnRule;
use App\Rules\AzureBlobRules\AzureBlobOriginIsValidModelRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;

class AzureBlobWebhookDataValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[AzureBlobEventType::BLOB_CREATED->value] = [
            'eventType' => [
                'required',
                'string',
                new Enum(AzureBlobEventType::class)
            ],
            'subject' => 'required|string',
            'contentType' => [
                'required',
                'string',
                new Enum(AllowedMimeTypes::class)
            ],
            'contentLength' => [
                'required',
                'integer',
                'max:1610612736',
            ],
            'origin' => [
                'required',
                'string',
                new Enum(AzureBlobOriginRequest::class),
                new AzureBlobOriginIsValidModelRule()
            ],
            'origin_id' => [
                'required',
                'integer'
            ]
        ];

        $this->rules[AzureBlobEventType::BLOB_DELETED->value] = [
            'eventType' => [
                'required',
                'string',
                new Enum(AzureBlobEventType::class)
            ],
            'subject' => 'required|string',
            'contentType' => [
                'required',
                'string',
                new Enum(AllowedMimeTypes::class)
            ],
            'origin' => [
                'required',
                'string',
                new Enum(AzureBlobOriginRequest::class),
                new AzureBlobOriginIsValidModelRule()
            ],
            'origin_id' => [
                'required',
                'integer',
            ],
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class),
            ],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function validate(AzureBlobWebhookServiceDTO $dto){
        $data = $dto->toArray();
        $rules = $this->rules[$data['eventType']];

        if (AzureBlobOriginRequest::tryFrom($data['origin'])) {
            $rules['origin_id'][] = "exists:{$data['origin']},id";
        }

        $rules['input_alias'][] = new AzureBlobInputAliasIsValidColumnRule(
            $data['origin_children'] ?? $data['origin']
        );

        Validator::make($data, $rules)->validate();
    }
}
