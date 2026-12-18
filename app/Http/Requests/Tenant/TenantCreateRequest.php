<?php

namespace App\Http\Requests\Tenant;

use App\Models\Tenant;
use App\Rules\ValidDnsDomainRule;
use Illuminate\Foundation\Http\FormRequest;

class TenantCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Tenant::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|unique:tenants,name',
            'domain' => [
                'required',
                'string',
                new ValidDnsDomainRule()
            ],
            'dominant_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/'
        ];
    }
}
