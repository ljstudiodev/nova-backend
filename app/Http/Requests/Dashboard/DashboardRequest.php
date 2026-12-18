<?php

namespace App\Http\Requests\Dashboard;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\Enums\RoleNames;
use App\Enums\TimeRange;
use App\Policies\DashboardPolicy;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Enum;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (new DashboardPolicy())->list($this->user());
    }

    public function rules(): array{
        return [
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
            'time_range' => ['sometimes','nullable', new Enum(TimeRange::class)],
            'granularity' => ['sometimes', 'nullable', new Enum(TimeRange::class)],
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
        ];
    }

    protected function prepareForValidation()
    {
        if(Auth::user()->hasRole(RoleNames::MANAGER->value)){
            $this->merge([
                'customer_id' => Auth::user()->customer_id
            ]);
        }
        if (Auth::user()->hasRole(RoleNames::DIRECTOR->value)) {
            $this->merge([
                'tenant_id' => Auth::user()->tenant_id
            ]);
        }
        if (Auth::user()->hasRole(RoleNames::TRAINER->value)) {
            $repository = app(CourseRepositoryInterface::class);
            $courseIds = $repository->getCourses(CourseRepositoryDTO::fromArray([
                'instructor_id' => Auth::id()
            ]))->pluck('id')->toArray();
            $this->merge([
                'course_id' => count($courseIds) > 0 ? $courseIds : [0],
                'tenant_id' => Auth::user()->tenant_id ?? null,
                'customer_id' => Auth::user()->customer_id ?? null,
            ]);
        }
    }
}
