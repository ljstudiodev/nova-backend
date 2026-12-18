<?php

namespace App\Validators;

use App\DTO\Service\SubscriptionServiceDTO;
use App\Rules\UniqueCompositeRule;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\SubscriptionReasons;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class SubscriptionValidator
{
    private const ORDER_COLUMNS = [
        'subscriber_id',
        'publisher_id',
        'reason',
        'created_at',
        'updated_at'
    ];

    private array $rules;

    public function __construct()
    {
        $this->rules[CrudRules::GET->value] = [
            'subscriber_id' => [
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
            'publisher_id' => [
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
            'reason' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    $values = is_array($value) ? $value : [$value];

                    foreach ($values as $v) {
                        if (!SubscriptionReasons::tryFrom($v)) {
                            $fail('The :attribute must be a subscription reason or an array of subscription reasons.');
                            return;
                        }
                    }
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
            'created_at' => 'sometimes|nullable|array',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array',
            'updated_at.*' => 'date',
            'orderColumn' => [
                'sometimes',
                'nullable',
                Rule::in(self::ORDER_COLUMNS)
            ],
            'orderDirection' => 'sometimes|nullable|in:ASC,DESC',
        ];

        $this->rules[CrudRules::CREATE->value] = [
            'subscriber_id' => ['required','integer','exists:users,id'],
            'publisher_id' => ['required','integer','exists:users,id'],
            'reason' => [
                'required',
                new Enum(SubscriptionReasons::class)
            ]
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'subscriber_id' => ['sometimes','integer','exists:users,id'],
            'publisher_id' => ['sometimes','integer','exists:users,id'],
            'reason' => [
                'sometimes',
                new Enum(SubscriptionReasons::class)
            ]
        ];
    }

    public function validate(CrudRules $method, SubscriptionServiceDTO $dto = null, $id = null){
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);
        $rules = $this->rules;

        if ($method == CrudRules::CREATE) {
            $rules[$method->value]['subscriber_id'][] = Rule::unique('subscriptions')
                ->where(fn ($query) =>
                    $query->where('publisher_id', $dto->publisher_id)
                );

            $rules[$method->value]['publisher_id'][] = Rule::unique('subscriptions')
                ->where(fn ($query) =>
                    $query->where('subscriber_id', $dto->subscriber_id)
                );
        }

        if ($method == CrudRules::UPDATE) {
            $rules[$method->value]['subscriber_id'][] = new UniqueCompositeRule('subscriptions', ['subscriber_id', 'publisher_id'], $id);

            $rules[$method->value]['publisher_id'][] = new UniqueCompositeRule('subscriptions', ['subscriber_id', 'publisher_id'], $id);
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
