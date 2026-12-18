<?php

namespace App\Http\Requests\Course;

use App\Enums\ContentVisibility;
use App\Enums\TimeRange;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicMostAcquiredCourseRequest extends FormRequest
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
            'time_range' => ['required', Rule::enum(TimeRange::class)],
            'content_visibility' => ['sometimes', Rule::enum(ContentVisibility::class)],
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
            'tenant_id' => 'sometimes|nullable',
            'customer_id' => 'sometimes|nullable',
            'is_active' => 'sometimes|nullable|boolean',
            'perPage' => 'sometimes|nullable|integer|min:1|max:50',
            'created_at' => 'sometimes|nullable|array',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array',
            'updated_at.*' => 'date',
        ];
    }

    protected function prepareForValidation(){
        $this->merge([
            'tenant_id' => null,
            'customer_id' => null,
            'is_active' => true,
            'content_visibility' => ContentVisibility::GLOBAL->value,
        ]);
    }
}
