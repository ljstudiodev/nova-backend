<?php

namespace App\Validators\Exam;

use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Rules\ExamAttemptAnswersMatchQuestionsRule;
use App\Rules\ExamAttemptsMaxRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ExamAttemptValidator
{
    private const ORDER_COLUMNS = [
        'id',
        'user_id',
        'exam_id',
        'attempt_number',
        'score',
        'passed',
        'started_at',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){

        $this->rules[CrudRules::GET->value] = [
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
            'started_at' => 'sometimes|nullable|date',
            'completed_at' => 'sometimes|nullable|date',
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
            'user_id' => [
                'required',
                'exists:users,id',
            ],
            'exam_id' => [
                'required',
                'exists:exams,id',
            ],
            'attempt_number' => [new ExamAttemptsMaxRule],
            'score' => 'prohibited',
            'passed' => 'prohibited',
            'answers' => [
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
                            else if (is_array($itemValue) && count($itemValue) === 0) {
                                $fail("O valor do json não pode ser um array vazio");
                            }
                            else if (is_array($itemValue)) {
                                foreach ($itemValue as $item) {
                                    if (filter_var($item, FILTER_VALIDATE_INT) === false) {
                                        $fail("O valor do json precisa ser um inteiro válido.");
                                    }
                                }
                            }
                        }
                    }
                },
                new ExamAttemptAnswersMatchQuestionsRule
            ],
            'started_at' => 'required|date',
            'completed_at' => 'sometimes|nullable|date',
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'user_id' => [
                'sometimes',
                'exists:users,id',
            ],
            'exam_id' => [
                'missing',
            ],
            'attempt_number' => 'missing',
            'score' => 'missing',
            'passed' => 'missing',
            'answers' => [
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
                            else if (is_array($itemValue) && count($itemValue) === 0) {
                                $fail("O valor do json não pode ser um array vazio");
                            }
                            else if (is_array($itemValue)) {
                                foreach ($itemValue as $item) {
                                    if (filter_var($item, FILTER_VALIDATE_INT) === false) {
                                        $fail("O valor do json precisa ser um inteiro válido.");
                                    }
                                }
                            }
                        }
                    }
                },
                new ExamAttemptAnswersMatchQuestionsRule
            ],
            'started_at' => 'sometimes|date',
            'completed_at' => 'sometimes|nullable|date',
        ];

    }

    public function validate(CrudRules $method, ?ExamAttemptServiceDTO $dto, ?int $id = null){
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        Validator::make($data, $rules[$method->value])->validate();
    }
}
