<?php

namespace App\Http\Requests\Exam;

use App\Enums\RoleNames;
use App\Models\Exam;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExamListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'id',
        'name',
        'description',
        'created_by',
        'node_id',
        'course_id',
        'duration_minutes',
        'passing_score',
        'max_attempts',
        'is_active',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', Exam::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|nullable|string',
            'description' => 'sometimes|nullable|string',
            'created_by' => [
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
            'node_id' => [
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
            'duration_minutes' => 'sometimes|nullable|array',
            'duration_minutes.*' => 'integer|min:2|max:2',
            'passing_score' => 'sometimes|nullable|array',
            'passing_score.*' => 'integer|min:2|max:2',
            'max_attempts' => 'sometimes|nullable|integer',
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
            'created_at' => 'sometimes|nullable|array',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array',
            'updated_at.*' => 'date',
            'orderColumn' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(self::ORDER_COLUMNS)
            ],
            'orderDirection' => 'sometimes|nullable|in:ASC,DESC',
        ];
    }

    protected function prepareForValidation(){
        if (Auth::user()->hasRole(RoleNames::TRAINER->value)){
            $this->merge([
                'created_by' => Auth::id(),
            ]);
        }
    }
}
