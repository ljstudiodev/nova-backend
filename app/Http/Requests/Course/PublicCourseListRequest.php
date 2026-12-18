<?php

namespace App\Http\Requests\Course;

use App\Enums\ContentVisibility;
use App\Enums\OrderDirection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class PublicCourseListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'id',
        'name',
        'course_dependency_id',
        'price',
        'training_id',
        'certificate_validity_months',
        'created_at',
        'updated_at',
    ];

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
            'content_visibility' => ['sometimes', Rule::enum(ContentVisibility::class)],
            'name' => 'sometimes|nullable|string',
            'training_id' => [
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
            'course_dependency_id' => [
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
            'certificate_validity_months' => 'prohibited',
            'price' => 'sometimes|nullable|array',
            'price.*' => 'integer',
            'workload' => 'sometimes|nullable|array',
            'workload.*' => 'integer',
            'is_active' => 'sometimes|nullable|boolean',
            'perPage' => 'sometimes|nullable|integer|min:1|max:50',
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
            'orderDirection' => [
                'sometimes',
                'nullable',
                new Enum(OrderDirection::class)
            ],
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'is_active' => true,
            // Sem usuario para saber quem ve: somente o conteudo global
            'content_visibility' => ContentVisibility::GLOBAL->value,
        ]);
    }
}
