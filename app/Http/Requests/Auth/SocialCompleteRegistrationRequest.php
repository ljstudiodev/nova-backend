<?php

namespace App\Http\Requests\Auth;

use App\Rules\CustomerBelongsToTenantRule;
use Illuminate\Foundation\Http\FormRequest;

class SocialCompleteRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Nome e e-mail vêm do provider (guardados no registration_token), nunca do corpo da requisição.
     * O role é sempre Student, como no cadastro normal.
     */
    public function rules(): array
    {
        return [
            'registration_token' => 'required|string|max:255',
            'user_doc' => 'required|string|max:255',
            'tenant_id' => 'required|integer|exists:tenants,id',
            'customer_id' => ['integer', 'exists:customers,id', new CustomerBelongsToTenantRule($this->input('tenant_id'))],
            'phone' => 'string|digits_between:8,20',
        ];
    }
}
