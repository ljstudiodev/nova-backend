<?php

namespace App\Validators;

use App\DTO\Service\LessonServiceDTO;
use App\Enums\ContentVisibility;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;

class LessonValidator
{
    private const ORDER_COLUMNS = [
        'name',
        'node_id',
        'order',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];

    public function __construct(){
        $this->rules[CrudRules::GET->value] = [
            'name' => 'sometimes|nullable|string',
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
            'content_visibility' => ['sometimes', 'nullable', new Enum(ContentVisibility::class)],
            'tenant_id' => [
                'required_if:content_visibility,own_customer,whole_tenant', // o alcance global nao depende de tenant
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
            'customer_id' => [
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
            'order' => 'sometimes|nullable|integer|min:0',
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
            'name' => 'required|string',
            'node_id' => 'required|integer|exists:nodes,id',
            'order' => 'sometimes|nullable|integer|min:0',
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'name' => 'sometimes|string',
            'node_id' => 'sometimes|integer|exists:nodes,id',
            'order' => 'sometimes|integer|min:0',
            'remove_thumbnail' => 'sometimes|boolean',
            'remove_video' => 'sometimes|boolean',
            'attachment_to_delete_ids' => ['sometimes', 'nullable', 'array'],
            'attachment_to_delete_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function validate(CrudRules $method, ?LessonServiceDTO $dto, ?int $id = null): void{
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        $rules = $this->rules[$method->value];

        if ($method == CrudRules::UPDATE && $id !== null) {
            $rules['attachment_to_delete_ids.*'][] = Rule::exists('lesson_attachments', 'id')
                ->where('lesson_id', $id)
                ->whereNull('deleted_at');
        }

        Validator::make($data, $rules)->validate();
    }
}
