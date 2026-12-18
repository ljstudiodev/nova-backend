<?php

namespace App\Validators;

use App\DTO\Service\TrailServiceDTO;
use App\Rules\UniqueCompositeRule;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;

class TrailValidator
{
    private const ORDER_COLUMNS = [
        'name',
        'created_by',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){

        $this->rules[CrudRules::GET->value] = [
            'name' => 'sometimes|nullable|string',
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
            'is_public' => 'sometimes|nullable|boolean',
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
                'string'
            ],
            'created_by' => [
                'required',
                'integer',
                'exists:users,id'
            ],
            'is_public' => 'required|boolean',
            'courses' => 'sometimes|nullable|array',
            'courses.*.course_id' => 'required|integer|exists:courses,id',
            'courses.*.order' => 'required|integer',
            'completed_at' => 'prohibited'
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'name' => [
                'sometimes',
                'string'
            ],
            'created_by' => [
                'sometimes',
                'integer',
                'exists:users,id'
            ],
            'is_public' => 'sometimes|boolean',
            'courses' => 'sometimes|array',
            'courses.*.course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],
            'courses.*.order' => [
                'required',
                'integer'
            ],
            'completed_at' => 'missing'
        ];
    }

    public function validate(CrudRules|CustomRules $method, ?TrailServiceDTO $dto, ?int $id = null){
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::UPDATE || $method == CrudRules::CREATE){
            if (!empty($dto->name)){
                $rules[$method->value]['name'][] = new UniqueCompositeRule('trails', ['created_by', 'name'], $id);
            }

            if (!empty($dto->created_by)){
                $rules[$method->value]['created_by'][] = new UniqueCompositeRule('trails', ['created_by', 'name'], $id);
            }
        }

        $validator = Validator::make($data, $rules[$method->value]);

        if ($method == CrudRules::UPDATE || $method == CrudRules::CREATE){
            $validator->after(function ($validator) use ($dto) {

                if (empty($dto->courses)) {
                    return;
                }

                $courseIds = collect($dto->courses)->pluck('course_id');

                if ($courseIds->duplicates()->isNotEmpty()) {
                    $validator->errors()->add(
                        'courses',
                        'Course already attached to this trail.'
                    );
                }
            });
        }

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
}
