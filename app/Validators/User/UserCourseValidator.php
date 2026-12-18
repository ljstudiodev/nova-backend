<?php

namespace App\Validators\User;

use App\DTO\Service\User\UserCoursesServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CustomRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UserCourseValidator
{
    private array $rules;

    private const ORDER_COLUMNS = [
        'user_id',
        'training_id',
        'training_name',
        'course_id',
        'course_name',
        'course_price',
        'created_at',
        'updated_at',
    ];

    public function __construct(){
        $this->rules[CustomRules::GET_USER_COURSES->value] = [
            'user_id' => [
                'required',
                'integer',
                'exists:users,id'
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
            'vendor_id' => "sometimes|nullable|integer|exists:users,id",
            'created_at' => 'sometimes|nullable|array|min:2|max:2',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array|min:2|max:2',
            'updated_at.*' => 'date',
            'completed_at' => 'sometimes|nullable|array',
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
        ];

        $this->rules[CustomRules::GET_USER_COURSES_TRAINING->value] = [
            'user_id' => 'required|exists:users,id',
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
            'completed_at' => 'sometimes|nullable|array',
            'completed_at.*' => 'date',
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

    public function validate(CustomRules $method, UserCoursesServiceDTO $dto, $id = null): void{
        $rules = $this->rules;
        $data = $dto?->toArray() ?? [];
        $data['user_id'] = $id;
        Validator::make($data, $rules[$method->value])->validate();
    }
}
