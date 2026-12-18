<?php

namespace App\Validators;

use App\DTO\Service\GroupServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class GroupValidator
{
    private const ORDER_COLUMNS = [
        'name',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){

        $this->rules[CrudRules::GET->value] = [
            'name' => 'sometimes|nullable|string',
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
            'name' => 'required|string|unique:groups,name',
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'name' => [
                'required',
                'string'
            ],
        ];
    }

    public function validate(CrudRules $method, ?GroupServiceDTO $dto, ?int $id = null){
        $rules = $this->rules;
        $data = $dto?->toArray() ?? [];

        if ($method == CrudRules::UPDATE){
            $rules[$method->value]['name'][] = Rule::unique('groups', 'name')->ignore($id);
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
