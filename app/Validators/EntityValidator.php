<?php

namespace App\Validators;

use App\DTO\Service\EntityServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class EntityValidator
{
    private const ORDER_COLUMNS = [
        'name',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct()
    {
        $this->rules[CrudRules::GET->value] = [
            'dominant_color' => 'sometimes|nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'sometimes|nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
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
            'name' => 'required|string|unique:entities,name',
            'dominant_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'name' => [
                'sometimes',
                'string'
            ],
            'remove_logo' => 'sometimes|boolean',
            'dominant_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/',
        ];
    }

    public function validate(CrudRules $method, ?EntityServiceDTO $dto, ?int $id = null)
    {
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::UPDATE) {
            $rules[$method->value]['name'][] = Rule::unique('entities', 'name')->ignore($id);
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
