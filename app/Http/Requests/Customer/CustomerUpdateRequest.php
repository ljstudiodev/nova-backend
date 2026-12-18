<?php

namespace App\Http\Requests\Customer;

use App\Enums\RoleNames;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(CustomerRepositoryInterface $repository): bool
    {
        $customer = $repository->getCustomerById($this->route('id'));
        return $this->user()->can('update', $customer);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules =  [
            'tenant_id' => 'missing',
            'company_alias' => 'sometimes|string',
            'company_name' => 'sometimes|string',
            'company_doc' => [
                "sometimes",
                "string",
                Rule::unique('customers', 'company_doc')->ignore($this->route('id'))
            ],
            'phone' => 'sometimes|nullable|string',
            'site' => 'sometimes|nullable|string',
            'country_id' => 'sometimes|integer|exists:countries,id',
            'state' => 'sometimes|nullable|string',
            'city' => 'sometimes|nullable|string',
            'zipcode' => 'sometimes|string',
            'address' => 'sometimes|string',
        ];

        if ($this->user()->hasRole(RoleNames::MANAGER->value)){
            $rules['company_doc'] = 'missing';
        }

        return $rules;
    }
}
