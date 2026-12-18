<?php

namespace App\Http\Requests\User;

use App\Enums\RoleNames;
use App\Models\User;
use App\Rules\Base64ImageRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Policies\UserPolicy;

class UserListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'name',
        'email',
        'user_doc',
        'phone',
        'professional_register',
        'is_contact_public',
        'customer_id',
        'created_at',
        'updated_at',
    ];
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', User::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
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
            'tenant_id' => [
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
            'user_doc' => 'sometimes|nullable|string|max:255',
            'phone' => 'sometimes|nullable|string|digits_between:8,20',
            'professional_register' => 'sometimes|nullable|string',
            'is_contact_public' => 'sometimes|nullable|boolean',
            'role' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    $values = is_array($value) ? $value : [$value];

                    foreach ($values as $v) {
                        if (!RoleNames::tryFrom($v)) {
                            $fail('The :attribute must be an user role or an array of role names.');
                            return;
                        }
                    }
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
            'created_at' => 'sometimes|nullable|array',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array',
            'updated_at.*' => 'date',
            'orderColumn' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(self::ORDER_COLUMNS),
            ],
            'orderDirection' => 'sometimes|nullable|in:ASC,DESC',
        ];

        if (Auth::user()->hasRole(RoleNames::TRAINER->value)) {
            $rules['instructor_id'] = ['sometimes', 'nullable', ExistsWithTrashedRule::make($this->user(), 'users', 'id', UserPolicy::class, User::class, $this->input('instructor_id'))];
        } else {
            $rules['instructor_id'] = 'prohibited';
        }

        return $rules;
    }

    protected function prepareForValidation()
    {
        if (Auth::user()->hasRole(RoleNames::MANAGER->value)){
            $this->merge([
                'customer_id' => Auth::user()->customer_id
            ]);
        }

        if (Auth::user()->hasRole(RoleNames::DIRECTOR->value)){
            $this->merge([
                'tenant_id' => Auth::user()->tenant_id
            ]);
        }

        if (Auth::user()->hasRole(RoleNames::TRAINER->value)){
            $this->merge([
                'instructor_id' => Auth::user()->id
            ]);
        }
    }
}
