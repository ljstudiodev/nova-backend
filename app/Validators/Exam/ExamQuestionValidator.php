<?php

namespace App\Validators\Exam;

use App\DTO\Service\Exam\ExamQuestionServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\QuestionTypes;
use App\Enums\RulesToValidators\CrudRules;
use App\Rules\CheckIfValueIsNotChangedRule;
use App\Rules\ExamMaxScoreRule;
use App\Rules\QuestionTypeMultipleChoiceAnswerRule;
use App\Rules\QuestionTypeSimpleChoiceAnswerRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ExamQuestionValidator
{
    private const ORDER_COLUMNS = [
        'exam_id',
        'question_type',
        'correct_answer',
        'score',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){
        $this->rules[CrudRules::GET->value] = [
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
            'options' => 'sometimes|nullable|array',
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

        $this->rules[CrudRules::CREATE->value] = [
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'question' => 'required|string',
            'question_type' => ['required', new Enum(QuestionTypes::class)],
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
                'required',
            ],
            'score' => ['required','integer'],
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'exam_id' => [
                'required',
                'integer',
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
            ],
            'score' => ['sometimes','integer'],
        ];

    }

    public function validate(CrudRules $method, ?ExamQuestionServiceDTO $dto, ?int $id = null){
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if (isset($data['question_type'])){
            $rules[CrudRules::UPDATE->value]['correct_answer'][] = match ($data['question_type']) {
                QuestionTypes::MULTIPLE_CHOICE => new QuestionTypeMultipleChoiceAnswerRule(),
                QuestionTypes::SIMPLE_CHOICE => new QuestionTypeSimpleChoiceAnswerRule(),
            };
            $rules[CrudRules::CREATE->value]['correct_answer'][] = match ($data['question_type']) {
                QuestionTypes::MULTIPLE_CHOICE => new QuestionTypeMultipleChoiceAnswerRule(),
                QuestionTypes::SIMPLE_CHOICE => new QuestionTypeSimpleChoiceAnswerRule(),
            };
        }

        if ($method === CrudRules::CREATE && key_exists('score', $data)){
            $rules[CrudRules::CREATE->value]['score'][] = new ExamMaxScoreRule($data['exam_id']);
        }

        if ($method === CrudRules::UPDATE){
            $rules[CrudRules::UPDATE->value]['exam_id'][] = new CheckIfValueIsNotChangedRule($id);
            if (key_exists('score', $data)){
                $rules[CrudRules::UPDATE->value]['score'][] = new ExamMaxScoreRule($data['exam_id'], $id);
            }
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
