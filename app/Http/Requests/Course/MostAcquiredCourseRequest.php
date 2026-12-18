<?php

namespace App\Http\Requests\Course;

use App\Enums\RoleNames;
use App\Enums\TimeRange;
use App\Policies\MostAcquiredCoursePolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Tenant;
use App\Models\Customer;
use App\Policies\TenantPolicy;
use App\Policies\CustomerPolicy;

class MostAcquiredCourseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (new MostAcquiredCoursePolicy())->list();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'time_range' => ['required', Rule::enum(TimeRange::class)],
            'supervisor_id' => [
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
            'entity_id' => [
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
            'instructor_id' => [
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
            'tenant_id' => ['sometimes', 'nullable', ExistsWithTrashedRule::make($this->user(), 'tenants', 'id', TenantPolicy::class, Tenant::class, $this->input('tenant_id'))],
            'customer_id' => ['sometimes', 'nullable', ExistsWithTrashedRule::make($this->user(), 'customers', 'id', CustomerPolicy::class, Customer::class, $this->input('customer_id'))],
            'perPage' => 'sometimes|nullable|integer',
            'created_at' => 'sometimes|nullable|array',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array',
            'updated_at.*' => 'date',
        ];

        if ($this->user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])) {
            $rules['created_by'] = [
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
            ];
        } else {
            $rules['created_by'] = 'prohibited';
        }

        return $rules;
    }

    protected function prepareForValidation(){
        $user = $this->user();

        if (!$this->user()->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])) {
            $scope = [
                'tenant_id'   => $user->tenant_id,
                'customer_id' => $user->customer_id,
            ];

            if ($user->hasRole(RoleNames::TRAINER->value)) {
                $scope['instructor_id'] = $user->id;
            }

            $this->merge($scope);
        }
    }
}
