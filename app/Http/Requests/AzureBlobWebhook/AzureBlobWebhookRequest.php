<?php

namespace App\Http\Requests\AzureBlobWebhook;

use App\Enums\AllowedMimeTypes;
use App\Enums\AzureBlobEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class AzureBlobWebhookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->route('secret') === config('services.azure.webhook_secret');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->input('0.eventType') === AzureBlobEventType::BLOB_HANDSHAKE->value
            ? [
                '*' => 'array',
                '*.eventType' => [
                    'required',
                    new Enum(AzureBlobEventType::class)
                ],
                '*.subject' => 'sometimes|nullable|string',
                '*.data' => 'required|array',
                '*.data.validationCode' => [
                    'required',
                    'string',
                ],
                '*.data.validationUrl' => [
                    'sometimes',
                    'nullable',
                    'url',
                ],
            ]
            : [
                '*' => 'array',
                '*.eventType' => [
                    'required',
                    new Enum(AzureBlobEventType::class)
                ],
                '*.subject' => 'required|string',
                '*.data' => 'required|array',
                '*.data.contentType' => [
                    'required',
                    'string',
                    new Enum(AllowedMimeTypes::class)
                ],
                '*.data.contentLength' => [
                    'sometimes',
                    'integer',
                    'max:1610612736',
            ],
        ];
    }
}
