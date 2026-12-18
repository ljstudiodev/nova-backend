<?php

namespace App\Http\Requests\Certificate;

use App\Enums\OrderDirection;
use App\Enums\RoleNames;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Policies\UserPolicy;

class CertificateListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'id',
        'user_id',
        'course_id',
        'due_date',
        'created_at',
        'updated_at',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', Certificate::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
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
            'course_id' => [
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
            'supervisor_id' => [
                'nullable',
                'integer',
                ExistsWithTrashedRule::make(
                    $this->user(),
                    'users',
                    'id',
                    UserPolicy::class,
                    User::class,
                    $this->input('supervisor_id')
                )],
            'certificate_hash' => 'prohibited',
            'is_active' => 'sometimes|nullable|boolean',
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
                Rule::in(self::ORDER_COLUMNS)
            ],
            'orderDirection' => [
                'sometimes',
                'nullable',
                new Enum(OrderDirection::class)
            ],
        ];
    }

    protected function prepareForValidation()
    {
        if ($this->user()->hasRole(RoleNames::STUDENT->value)){
            $this->merge([
                'user_id' => $this->user()->id,
            ]);
        }

        if ($this->user()->hasAnyRole([
            RoleNames::TRAINER->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
        ])){
            $this->merge([
                'supervisor_id' => $this->user()->id,
            ]);
        }
    }
}
