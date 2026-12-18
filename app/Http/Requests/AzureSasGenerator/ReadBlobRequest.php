<?php

namespace App\Http\Requests\AzureSasGenerator;

use App\Enums\AllowedExtensionTypes;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobOriginRequest;
use App\Enums\AzureBlobSignedPermissions;
use App\Policies\AzureBlobPolicy;
use App\Rules\AzureBlobRules\AzureBlobInputAliasIsValidColumnRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ReadBlobRequest extends FormRequest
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

        return (new AzureBlobPolicy())->read($this->user(), $id, $origin);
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
            'mime' => 'prohibited',
            'extension' => 'prohibited',
            'size' => 'prohibited',
            'origin' => [
                'required',
                Rule::enum(AzureBlobOriginRequest::class),
                Rule::in(array_merge(
                    AzureBlobOriginRequest::toArrayAllowedOriginVideo(),
                    AzureBlobOriginRequest::toArrayAllowedOriginVideoIntro(),
                    AzureBlobOriginRequest::toArrayAllowedOriginRelationAttachments()
                ))
            ],
            'origin_id' => [
                'required',
                'integer',
            ],
            'origin_children' => [],
            'input_alias' => [
                'required',
                'string',
                Rule::in([
                    AzureBlobDatabaseColumnAliases::VIDEO->value,
                    AzureBlobDatabaseColumnAliases::VIDEO_INTRO->value,
                    AzureBlobDatabaseColumnAliases::ATTACHMENTS->value,
                ]),
            ],
        ];

        if (AzureBlobOriginRequest::tryFrom($this->input('origin'))){
            $rules['origin_id'][] = Rule::exists($this->input('origin'), 'id')->withoutTrashed();
        }

        if ($this->input('origin') === AzureBlobOriginRequest::LESSON_ATTACHMENTS->value){
            $rules['origin_children'][] = 'sometimes';
            $rules['origin_children'][] = 'nullable';
            $rules['origin_children'][] = Rule::in(AzureBlobOriginRequest::toArrayAllowedOriginRelationAttachments());
        } else {
            $rules['origin_children'][] = 'prohibited';
        }

        return $rules;
    }
}
