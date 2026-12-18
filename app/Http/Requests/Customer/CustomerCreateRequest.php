<?php

namespace App\Http\Requests\Customer;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Tenant;
use App\Policies\TenantPolicy;

class CustomerCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Customer::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'tenants', 'id', TenantPolicy::class, Tenant::class, $this->input('tenant_id'))],
            'company_alias' => 'required|string',
            'company_name' => 'required|string',
            'company_doc' => 'required|string|unique:customers,company_doc',
            'phone' => 'sometimes|string',
            'site' => 'sometimes|string',
            'country_id' => 'required|integer|exists:countries,id',
            'state' => 'sometimes|string',
            'city' => 'sometimes|string',
            'zipcode' => 'required|string',
            'address' => 'required|string'
        ];
    }
}
