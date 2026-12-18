<?php

namespace App\Http\Requests\ExamQuestion;

use App\Enums\OrderDirection;
use App\Enums\QuestionTypes;
use App\Enums\RoleNames;
use App\Models\ExamQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ExamQuestionListRequest extends FormRequest
{
    private const ORDER_COLUMNS = [
        'exam_id',
        'question_type',
        'correct_answer',
        'score',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('list', ExamQuestion::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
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
            'question' => 'sometimes|nullable|string',
            'question_type' => ['sometimes', 'nullable', new Enum(QuestionTypes::class)],
            'options' => [
                'sometimes',
                'nullable',
                'array',
                'min:1',
                function ($attribute, $value, $fail) {
                    if (is_array($value)) {
                        foreach ($value as $key => $itemValue) {
                            if (filter_var($key, FILTER_VALIDATE_INT) === false) {
                                $fail("O índice do json não é um inteiro válido.");
                            }
                            else if ($itemValue === null) {
                                $fail("O valor do json não pode ser null");
                            }
                            else if ($itemValue === '') {
                                $fail("O valor do json não pode ser uma string vazia");
                            }
                        }
                    }
                }
            ],
            'correct_answer' => [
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
            'score' => 'sometimes|nullable|array',
            'score.*' => 'sometimes|nullable|integer',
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
            'orderDirection' => [
                'sometimes',
                'nullable',
                new Enum(OrderDirection::class)
            ],
        ];
    }

    protected function prepareForValidation(){
        if (Auth::user()->hasRole(RoleNames::TRAINER->value)){
            $this->merge([
                'exam_id' => Auth::user()->exams()->pluck('id')->toArray()
            ]);
        }
    }
}
