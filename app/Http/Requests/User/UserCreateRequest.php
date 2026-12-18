<?php

namespace App\Http\Requests\User;

use App\Enums\RoleNames;
use App\Models\Tenant;
use App\Models\User;
use App\Rules\Base64ImageRule;
use App\Rules\CustomerHierarchyRule;
use App\Rules\RoleScaleRule;
use App\Rules\TenantHierarchyRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Customer;
use App\Policies\TenantPolicy;
use App\Policies\GroupPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\CoursePolicy;

class UserCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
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
            'password' => 'required|min:8|confirmed',
            'password_confirmation' => 'required|min:8',
            'customer_id' => [
                new CustomerHierarchyRule(),
            ],
            'tenant_id' => [
                new TenantHierarchyRule(),
            ],
            'user_doc' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users')->where(function ($query) {
                    return $query->where('email', $this->email);
                })
            ],
            'professional_register' => 'sometimes|nullable|string|unique:users,professional_register',
            'is_contact_public' => 'sometimes|nullable|boolean',
            'phone' => 'sometimes|nullable|string|digits_between:8,20',
            'role' => ['bail', 'required','string','exists:roles,name', new RoleScaleRule($this->user())],
            'courses' => 'sometimes|nullable|array|min:1',
            'courses.*.course_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class)],
            'courses.*.completed_at' => 'nullable|date',
            'voucher' => 'sometimes|nullable|string|unique:users,voucher',
            'groups' => 'sometimes|nullable|array',
            'groups.*' => [ExistsWithTrashedRule::make($this->user(), 'groups', 'id', GroupPolicy::class)],
            'signature' => ['nullable', 'sometimes', new Base64ImageRule()],
        ];

        if (!empty($this->input('tenant_id'))){
            $rules['tenant_id'][] = ExistsWithTrashedRule::make(
                $this->user(),
                'tenants',
                'id',
                TenantPolicy::class,
                Tenant::class,
                $this->input('tenant_id')
            );
        }

        if (!empty($this->input('customer_id'))){
            $rules['customer_id'][] = ExistsWithTrashedRule::make(
                $this->user(),
                'customers',
                'id',
                CustomerPolicy::class,
                Customer::class,
                $this->input('customer_id')
            );
        }

        // Hierarquia por ultimo: erros de role/campos basicos aparecem antes dos de tenant/customer
        return Arr::except($rules, ["tenant_id", "customer_id"]) + Arr::only($rules, ["tenant_id", "customer_id"]);
    }

    protected function prepareForValidation()
    {
        if (Auth::user()->hasRole(RoleNames::MANAGER->value)){
            $this->merge([
                'customer_id' => Auth::user()->customer_id,
                'tenant_id' => Auth::user()->tenant_id,
            ]);
        }

        if (Auth::user()->hasRole(RoleNames::DIRECTOR->value)){
            $this->merge([
                // customer_id segue o payload: Director cria Manager (que exige customer);
                // a CustomerHierarchyRule garante coerencia com o tenant e que Director/Admin nao tenham customer.
                'tenant_id' => Auth::user()->tenant_id,
            ]);
        }

        // Fallback pro tenant default, exceto Admin (nunca tem tenant)
        if (!$this->tenant_id && $this->input('role') !== RoleNames::ADMIN->value){
            $this->merge([
                'tenant_id' => Tenant::where('is_default', 1)->first()?->id
            ]);
        }
    }
}
