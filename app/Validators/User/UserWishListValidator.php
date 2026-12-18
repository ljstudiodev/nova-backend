<?php

namespace App\Validators\User;

use App\DTO\Service\User\UserWishListServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UserWishListValidator
{
    private array $rules;
    private const ORDER_COLUMNS = [
        'user_id',
        'course_id'
    ];
    public function __construct()
    {
        $this->rules[CrudRules::GET->value] = [
            'user_id' => [
                'sometimes',
                'nullable',
                'integer'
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

        $this->rules[CrudRules::CREATE->value] = [
            'user_id' => [
                'required',
                'integer',
                'exists:users,id'
            ],
            'course_id' => [
                'required',
                'integer',
                'exists:courses,id'
            ]
        ];
    }

    public function validate(CrudRules $method, UserWishListServiceDTO $dto = null, int $id = null){
        $rules = $this->rules;

        if ($method == CrudRules::CREATE){
            $rules[CrudRules::CREATE->value]['user_id'][] = Rule::unique('user_wish_lists')->where(function ($query) use($dto){
                return $query->where('course_id', $dto->course_id);
            });

            $rules[CrudRules::CREATE->value]['course_id'][] = Rule::unique('user_wish_lists')->where(function ($query) use($dto){
                return $query->where('user_id', $dto->user_id);
            });
        }
        $data = $dto?->toArray() ?? [];

        Validator::make($data, $rules[$method->value])->validate();
    }
}
