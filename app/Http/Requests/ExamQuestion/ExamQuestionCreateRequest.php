<?php

namespace App\Http\Requests\ExamQuestion;

use App\Enums\QuestionTypes;
use App\Models\ExamQuestion;
use App\Rules\ExamMaxScoreRule;
use App\Rules\ExamAttemptsMaxRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use App\Rules\ExistsWithTrashedRule;
use App\Models\Exam;
use App\Policies\ExamPolicy;

class ExamQuestionCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', ExamQuestion::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exam_id' => ['required', 'integer', ExistsWithTrashedRule::make($this->user(), 'exams', 'id', ExamPolicy::class, Exam::class, $this->input('exam_id'))],
            'question' => 'required|string',
            'question_type' => ['required', new Enum(QuestionTypes::class)],
            'options' => [
                'required',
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
            'attempt_number' => ['sometimes','integer', new ExamAttemptsMaxRule],
            'correct_answer' => [
                'required',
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
            'score' => ['required','integer', new ExamMaxScoreRule($this->input('exam_id'))],
        ];
    }
}
