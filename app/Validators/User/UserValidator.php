<?php

namespace App\Validators\User;

use App\DTO\Service\User\UserServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RoleNames;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Rules\Base64ImageRule;
use App\Rules\UniqueCompositeRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UserValidator
{
    private const ORDER_COLUMNS = [
        'name',
        'email',
        'user_doc',
        'professional_register',
        'is_contact_public',
        'phone',
        'customer_id',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){

        $this->rules[CrudRules::GET->value] = [
            'name' => 'sometimes|nullable|string|max:255',
            'email' => 'sometimes|nullable|string|email|max:255',
            'password' => 'sometimes|nullable|string|min:8',
            'customer_id' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
            'vendor_id' => "sometimes|nullable|integer",
            'user_doc' => 'sometimes|nullable|string|max:255',
            'phone' => 'sometimes|nullable|string|digits_between:8,20',
            'professional_register' => 'sometimes|nullable|string',
            'is_contact_public' => 'sometimes|nullable|boolean',
            'role' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if ($value instanceof RoleNames) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                        fn ($v) => $v instanceof RoleNames )
                    ){
                        return;
                    }

                    $fail('The :attribute must be a role name or an array of role name.');
                }
            ],
            'groups' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
            'courses' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ){
                        return;
                    }

                    $fail('The :attribute must be an integer or an array of integers.');
                }
            ],
            'voucher' => 'sometimes|nullable|string',
            'perPage' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if ($value === 'all') {
                        return;
                    }

                    if (filter_var($value, FILTER_VALIDATE_INT) !== false && (int) $value > 0) {
                        return;
                    }

                    $fail('The :attribute must be a positive integer or "all".');
                },
            ],
            'created_at' => 'sometimes|nullable|array|min:2|max:2',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array|min:2|max:2',
            'updated_at.*' => 'date',
            'orderColumn' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(self::ORDER_COLUMNS),
            ],
            'orderDirection' => [
                'sometimes',
                'nullable',
                new Enum(OrderDirection::class)
            ],
        ];

        $this->rules[CrudRules::CREATE->value] = [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255'
            ],
            'password' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|min:8',
            'tenant_id' => 'nullable|integer|exists:tenants,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'user_doc' => [
                'required',
                'string',
                'max:255'
            ],
            'professional_register' => 'sometimes|nullable|string|unique:users,professional_register',
            'is_contact_public' => 'sometimes|nullable|boolean',
            'phone' => 'nullable|string|digits_between:8,20',
            'role' => [
                'required',
                Rule::enum(RoleNames::class),
                'exists:roles,name'
            ],
            'courses' => 'sometimes|nullable|array',
            'courses.*.course_id' => 'required|integer|exists:courses,id',
            'courses.*.completed_at' => 'prohibited',
            'voucher' => 'sometimes|nullable|string|unique:users,voucher',
            'groups' => 'nullable|array',
            'groups.*' => 'exists:groups,id',
            'signature' => ['nullable', 'sometimes', new Base64ImageRule()],
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'name' => 'sometimes|string|max:255',
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255'
            ],
            'password' => 'sometimes|min:8|confirmed',
            'password_confirmation' => 'sometimes|required_with:password|min:8',
            'tenant_id' => 'missing',
            'customer_id' => 'sometimes|nullable|integer|exists:customers,id',
            'user_doc' => [
                'sometimes',
                'string',
                'max:255'
            ],
            'professional_register' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'is_contact_public' => 'sometimes|nullable|boolean',
            'phone' => 'sometimes|nullable|string|digits_between:8,20',
            'role' => [
                'sometimes',
                Rule::enum(RoleNames::class),
                'exists:roles,name'
            ],
            'courses' => 'sometimes|array',
            'courses.*.course_id' => 'sometimes|integer|exists:courses,id',
            'courses.*.completed_at' => 'missing',
            'voucher' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'groups' => 'nullable|array',
            'groups.*' => 'exists:groups,id',
            'signature' => ['nullable', 'sometimes', new Base64ImageRule()],
        ];

        $this->rules[CustomRules::UPDATE_USER_COURSE_COMPLETED->value] = [
            'courses' => 'required|array',
            'courses.*.course_id' => 'required|integer|exists:courses,id',
            'courses.*.completed_at' => 'date',
        ];
    }

    public function validate(CrudRules|CustomRules $method, ?UserServiceDTO $dto, $id = null): void{
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::CREATE){

            if (!empty($dto->user_doc)){
                $rules[$method->value]['email'][] = Rule::unique('users')->where(function ($query) use ($dto){
                    return $query->where('email', $dto->user_doc);
                });
            }

            if (!empty($dto->email)){
                $rules[$method->value]['user_doc'][] = Rule::unique('users')->where(function ($query) use ($dto) {
                    return $query->where('email', $dto->email);
                });
            }

        }

        if ($method == CrudRules::UPDATE){

            if (!empty($dto->email)){
                $rules[$method->value]['email'][] = new UniqueCompositeRule('users', ['email', 'user_doc'], $id);
            }

            if (!empty($dto->user_doc)){
                $rules[$method->value]['user_doc'][] = new UniqueCompositeRule('users', ['email', 'user_doc'], $id);
            }

            if (!empty($dto->professional_register)){
                $rules[$method->value]['professional_register'][] = Rule::unique('users', 'professional_register')->ignore($id);
            }

            if (!empty($dto->voucher)){
                $rules[$method->value]['voucher'][] = Rule::unique('users', 'voucher')->ignore($id);
            }
        }

        if ($method == CrudRules::GET){
            $rules[CrudRules::GET->value]['instructor_id'] = 'sometimes|nullable|exists:users,id';
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
