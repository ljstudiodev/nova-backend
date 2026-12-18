<?php

namespace App\Validators;

use App\DTO\Service\TrainingServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\TrainingTypes;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class TrainingValidator
{
    private const ORDER_COLUMNS = [
        'name',
        'training_type',
        'entity_id',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){

        $this->rules[CrudRules::GET->value] = [
            'name' => 'sometimes|nullable|string',
            'entity_id' => [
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
            'training_type' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (is_array($value) && collect($value)->every(
                            fn ($v) => TrainingTypes::tryFrom($v) instanceof TrainingTypes)
                    ){
                        return;
                    }

                    if (!is_array($value) && TrainingTypes::tryFrom($value) instanceof TrainingTypes) {
                        return;
                    }

                    $fail('The :attribute must be a training type or an array of training type.');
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
            'name' => 'required|string|unique:trainings,name',
            'entity_id' => 'nullable|integer|exists:entities,id',
            'training_type' => ['required', new Enum(TrainingTypes::class)]
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'name' => [
                'sometimes',
                'string',
            ],
            'entity_id' => 'sometimes|integer|exists:entities,id',
            'training_type' => ['sometimes', new Enum(TrainingTypes::class)],
        ];
    }

    public function validate(CrudRules $method, ?TrainingServiceDTO $dto, ?int $id = null){
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::UPDATE){
            $rules[$method->value]['name'][] = Rule::unique('trainings', 'name')->ignore($id);
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
