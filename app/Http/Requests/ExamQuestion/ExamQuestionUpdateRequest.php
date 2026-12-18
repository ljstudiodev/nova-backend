<?php

namespace App\Http\Requests\ExamQuestion;

use App\Enums\QuestionTypes;
use App\Models\ExamQuestion;
use App\Repositories\Contracts\Exam\ExamQuestionRepositoryInterface;
use App\Rules\CheckIfValueIsNotChangedRule;
use App\Rules\ExamMaxScoreRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ExamQuestionUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(ExamQuestionRepositoryInterface $repository): bool
    {
        $examQuestion = $repository->getExamQuestionById($this->route('id'));
        return $this->user()->can('update', $examQuestion);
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
                'required',
                'integer',
                new CheckIfValueIsNotChangedRule($this->route('id')),
            ],
            'question' => 'sometimes|string',
            'question_type' => ['sometimes', new Enum(QuestionTypes::class)],
            'options' => [
                'sometimes',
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
            'score' => ['sometimes','integer', new ExamMaxScoreRule($this->integer('exam_id'), $this->route('id'))],
        ];
    }
}
