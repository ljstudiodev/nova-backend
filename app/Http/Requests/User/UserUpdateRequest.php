<?php

namespace App\Http\Requests\User;

use App\Enums\RoleNames;
use App\Rules\UniqueCompositeRule;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Rules\Base64ImageRule;
use App\Rules\CustomerHierarchyRule;
use App\Rules\RoleScaleRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Customer;
use App\Policies\GroupPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\CoursePolicy;

class UserUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(UserRepositoryInterface $repository): bool
    {
        $user = $repository->getUserById($this->route('id'));
        return $this->user()->can('update', $user);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => 'sometimes|string|max:255',
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                new UniqueCompositeRule('users', ['email', 'user_doc'], $this->route('id'))
            ],
            'password' => 'sometimes|min:8|confirmed',
            'password_confirmation' => 'sometimes|required_with:password|min:8',
            'customer_id' => [
                'nullable',
                new CustomerHierarchyRule($this->route('id')),
                ExistsWithTrashedRule::make($this->user(), 'customers', 'id', CustomerPolicy::class, Customer::class, $this->input('customer_id'))
            ],
            'tenant_id' => 'missing',
            'user_doc' => [
                'sometimes',
                'string',
                'max:255',
                new UniqueCompositeRule('users', ['email', 'user_doc'], $this->route('id'))
            ],
            'professional_register' => [
                'sometimes',
                'nullable',
                'string',
                Rule::unique('users', 'professional_register')->ignore($this->route('id'))
            ],
            'is_contact_public' => 'sometimes|nullable|boolean',
            'phone' => 'sometimes|nullable|string|digits_between:8,20',
            'role' => ['bail', 'sometimes','string','exists:roles,name',new RoleScaleRule($this->user(), (int) $this->route('id'))],
            'courses' => 'sometimes|array',
            'courses.*.course_id' => ['integer', ExistsWithTrashedRule::make($this->user(), 'courses', 'id', CoursePolicy::class)],
            'courses.*.completed_at' => '|date',
            'voucher' => [
                'sometimes',
                'nullable',
                'string',
                Rule::unique('users', 'voucher')->ignore($this->route('id'))
            ],
            'groups' => 'sometimes|array',
            'groups.*' => [ExistsWithTrashedRule::make($this->user(), 'groups', 'id', GroupPolicy::class)],
            'signature' => ['nullable','sometimes', new Base64ImageRule()],
        ];

        if (!$this->user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])) {
            if (!$this->user()->hasRole(RoleNames::DIRECTOR->value)){
                $rules['customer_id'] = ['missing', new CustomerHierarchyRule($this->route('id'))];
            }
        }

        // Hierarquia por ultimo: erros de role/campos basicos aparecem antes dos de tenant/customer
        return Arr::except($rules, ["customer_id"]) + Arr::only($rules, ["customer_id"]);
    }
}
