<?php

namespace App\Http\Requests\AzureSasGenerator;

use App\Enums\AllowedExtensionTypes;
use App\Enums\AllowedMimeTypes;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobOriginRequest;
use App\Enums\AzureBlobSignedPermissions;
use App\Enums\RoleNames;
use App\Policies\AzureBlobPolicy;
use App\Rules\AzureBlobRules\AzureBlobInputAliasIsValidColumnRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UploadVideoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $origin = AzureBlobOriginRequest::tryFrom($this->input('origin'));

        $id = filter_var($this->input('origin_id'), FILTER_VALIDATE_INT);
        if ($origin === null || $id === false){
            return true;
        }

        return (new AzureBlobPolicy())->uploadToAzure($this->user(), $id, $origin);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'quantity' => 'prohibited',
            'mime' => [
                'string',
                'required',
                Rule::in(AllowedMimeTypes::toArrayVideoMimes())
            ],
            'extension' => [
                'string',
                'required',
                Rule::in(AllowedExtensionTypes::toArrayAllowedExtensionsVideo())
            ],
            'size' => 'integer|max:1572864',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginVideo())
            ],
            'origin_id' => [
                'required',
                'integer',
            ],
            'origin_children' => 'prohibited',
            'input_alias' => [
                'required',
                'string',
                new Enum(AzureBlobDatabaseColumnAliases::class)
            ],
        ];

        if (AzureBlobOriginRequest::tryFrom($this->input('origin'))){
            $rules['origin_id'][] = Rule::exists($this->input('origin'), 'id')->withoutTrashed();
        }

        return $rules;
    }
}
