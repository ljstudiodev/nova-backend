<?php

namespace App\Validators;

use App\DTO\Service\Preference\PreferenceServiceDTO;
use App\Rules\UniqueCompositeRule;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\TrainingTypes;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class PreferenceValidator
{
    private const ORDER_COLUMNS = [
        'name',
        'course_id',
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
            'extra' => 'sometimes|nullable|string',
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
                'integer',
                'exists:users,id',
            ],
            'entity_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:entities,id',
            ],
            'training_type' => [
                'sometimes',
                'nullable',
                new Enum(TrainingTypes::class),
            ],
            'extra' => 'sometimes|nullable|string',
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'user_id' => [
                'sometimes',
                'integer',
                'exists:users,id',
            ],
            'entity_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:entities,id',
            ],
            'training_type' => [
                'sometimes',
                'nullable',
                new Enum(TrainingTypes::class),
            ],
            'extras' => 'sometimes|nullable|string',
        ];
    }

    public function validate(CrudRules $method, ?PreferenceServiceDTO $dto, ?int $id = null){
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::CREATE) {

            if (!empty($dto->entity_id)) {
                $rules[$method->value]['entity_id'][] = Rule::unique('preferences')
                    ->where(fn ($query) =>
                        $query->where('user_id', $dto->user_id)
                    );
            }

            if (!empty($dto->training_type)) {
                $rules[$method->value]['training_type'][] = Rule::unique('preferences')
                    ->where(fn ($query) =>
                        $query->where('user_id', $dto->user_id)
                    );
            }

        }

        if ($method == CrudRules::UPDATE){
            if (!empty($dto->entity_id)) {
                $rules[$method->value]['entity_id'][] = new UniqueCompositeRule('preferences', ['user_id', 'entity_id'], $id);
            }

            if (!empty($dto->training_type)) {
                $rules[$method->value]['training_type'][] = new UniqueCompositeRule('preferences', ['user_id', 'training_type'], $id);
            }
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
