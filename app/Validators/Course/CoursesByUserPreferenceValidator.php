<?php

namespace App\Validators\Course;

use App\DTO\Service\Course\CoursesByUserPreferencesServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CoursesByUserPreferenceValidator
{
    private const ORDER_COLUMNS = [
        'id',
        'name',
        'course_dependency_id',
        'price',
        'training_id',
        'created_by',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){

        $this->rules[CrudRules::GET->value] = [
            'user_id' => 'required|integer|exists:users,id',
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
                Rule::in(self::ORDER_COLUMNS),
            ],
            'orderDirection' => [
                'sometimes',
                'nullable',
                new Enum(OrderDirection::class)
            ],
        ];
    }

    public function validate(CrudRules $method, ?CoursesByUserPreferencesServiceDTO $dto){
        $data = $dto?->toArray() ?? [];
        Validator::make($data,  $this->rules[$method->value])->validate();
    }

}
