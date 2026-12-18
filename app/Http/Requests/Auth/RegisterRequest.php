<?php

namespace App\Http\Requests\Auth;

use App\Rules\CustomerBelongsToTenantRule;
use App\Rules\RegisterRoleRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->where(function ($query) {
                    return $query->where('user_doc', $this->user_doc);
                })
            ],
            'password' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|min:8',
            'tenant_id' => 'required|integer|exists:tenants,id',
            'customer_id' => ['integer', 'exists:customers,id', new CustomerBelongsToTenantRule($this->input('tenant_id'))],
            'user_doc' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users')->where(function ($query) {
                    return $query->where('email', $this->email);
                })
            ],
            'phone' => 'string|digits_between:8,20',
            'role' => ['required','string', new RegisterRoleRule()]
        ];
    }
}
