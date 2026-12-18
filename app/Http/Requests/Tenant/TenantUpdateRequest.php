<?php

namespace App\Http\Requests\Tenant;

use App\Models\Tenant;
use App\Rules\ValidDnsDomainRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', Tenant::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                Rule::unique('tenants', 'name')
                    ->ignore($this->route('id')),
            ],
            'domain' => [
                'bail',
                'sometimes',
                'string',
                new ValidDnsDomainRule()
            ],
            'remove_logo' => 'sometimes|boolean',
            'remove_icon' => 'sometimes|boolean',
            'remove_video_intro' => 'sometimes|boolean',
            'dominant_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/'
        ];
    }
}
