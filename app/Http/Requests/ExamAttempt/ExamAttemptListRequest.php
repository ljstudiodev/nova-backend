<?php

namespace App\Http\Requests\ExamAttempt;

use App\Enums\RoleNames;
use App\Models\ExamAttempt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExamAttemptListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'id',
        'user_id',
        'exam_id',
        'attempt_number',
        'score',
        'passed',
        'started_at',
        'completed_at'
    ];
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', ExamAttempt::class);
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
            'exam_id' => [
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
            'attempt_number' => 'sometimes|nullable|array|min:2|max:2',
            'attempt_number.*' => 'integer',
            'score' => 'sometimes|nullable|array|min:2|max:2',
            'score.*' => 'integer',
            'passed' => 'sometimes|nullable|boolean',
            'answers' => 'sometimes|nullable|json',
            'started_at' => 'sometimes|nullable|array|min:2|max:2',
            'started_at.*' => 'date',
            'completed_at' => 'sometimes|nullable|array|min:2|max:2',
            'completed_at.*' => 'date',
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
        if (Auth::user()->hasRole(RoleNames::STUDENT->value)){
            $this->merge([
                'user_id' => Auth::id(),
            ]);
        }
    }
}
