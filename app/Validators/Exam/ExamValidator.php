<?php

namespace App\Validators\Exam;

use App\DTO\Service\Exam\ExamServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ExamValidator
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
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){

        $this->rules[CrudRules::GET->value] = [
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
            'name' => [
                'required',
                'string',
            ],
            'description' => 'required|string',
            'created_by' => [
                'required',
                'integer',
                'exists:users,id',
            ],
            'node_id' => [
                'required_without:course_id',
                'integer',
                'exists:nodes,id',
                'nullable',
                'prohibits:course_id',
            ],
            'course_id' => [
                'required_without:node_id',
                'integer',
                'exists:courses,id',
                'nullable',
                'prohibits:node_id',
            ],
            'duration_minutes' => 'required|integer',
            'passing_score' => 'required|numeric',
            'max_attempts' => 'required|integer',
            'is_active' => 'required|boolean',
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'name' => [
                'sometimes',
                'string'
            ],
            'description' => 'sometimes|string',
            'created_by' => [
                'sometimes',
                'integer',
                'exists:users,id',
            ],
            'node_id' => [
                'missing',
            ],
            'course_id' => [
                'missing',
            ],
            'duration_minutes' => 'sometimes|integer',
            'passing_score' => 'sometimes|numeric',
            'max_attempts' => 'sometimes|integer',
            'is_active' => 'sometimes|boolean',
        ];
    }

    public function validate(CrudRules $method, ?ExamServiceDTO $dto, ?int $id = null){
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::UPDATE){
            $rules[$method->value]['name'][] = Rule::unique('exams')
                ->ignore($id)
                ->where(function ($query) use ($dto) {
                    return $query->where('course_id', $dto->course_id);
                });
        }

        if ($method == CrudRules::CREATE){
            $rules[$method->value]['name'][] = Rule::unique('exams')
                ->where(function ($query) use ($dto) {
                    return $query->where('course_id', $dto->course_id);
                });

            $rules[$method->value]['course_id'][] = Rule::unique('exams')
                ->where(function ($query) use ($dto) {
                    return $query->where('name', $dto->name);
                });
        }

        Validator::make($data, $rules[$method->value])->validate();
    }

}
