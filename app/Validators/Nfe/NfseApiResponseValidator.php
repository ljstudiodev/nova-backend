<?php

namespace App\Validators\Nfe;

use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;
use App\Enums\NfseStatus;
use App\Enums\RulesToValidators\NfseActionValidators;
use App\Rules\Iso8601Rule;
use App\Rules\IsValidPdfRule;
use App\Rules\MustBeNullRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class NfseApiResponseValidator
{
    private array $rules;

    public function __construct(){
        $this->rules[NfseActionValidators::QUEUE->value] = [
            'queued' => 'boolean|required',
            'invoice_id' => 'string|required',
            'status' => [
                'required',
                Rule::enum(NfseStatus::class)
            ],
        ];

        $this->rules[NfseActionValidators::CHECK->value] = [
            'status' => [
                'sometimes',
                'nullable',
                Rule::enum(NfseStatus::class)
            ],
            'chNFSe' => 'sometimes|nullable|string',
            'numeroNfe' => 'sometimes|nullable|string',
            'emittedAt' => [
                'sometimes',
                'nullable',
                new Iso8601Rule()
            ],
            'ambiente' => 'sometimes|nullable|string',
            'pdfUrl' => 'sometimes|nullable|url',
            'xmlUrl' => 'sometimes|nullable|url',
            'documentsCached' => 'sometimes|nullable|boolean',
            'errorCode'    => ['sometimes', 'nullable', 'string', new MustBeNullRule],
            'errorMessage' => ['sometimes', 'nullable', 'string', new MustBeNullRule],
            'errors'       => ['sometimes', 'nullable', 'array', new MustBeNullRule],
            'canceledAt' => [
                'sometimes',
                'nullable',
                new Iso8601Rule()
            ],
            'cancelXmlUrl' => 'sometimes|nullable|url',
        ];

        $this->rules[NfseActionValidators::DOC->value] = [
            'docBin' => ['required', new IsValidPdfRule]
        ];
    }

    public function validate(NfseResponseDTOInterface $dto, NfseActionValidators $validator): void{
        Validator::make($dto->toArray(), $this->rules[$validator->value])->validate();
    }
}
