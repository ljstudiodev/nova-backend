<?php

namespace App\Validators\Payment;

use App\DTO\Service\PaymentServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\Payment\PaymentMethod;
use App\Enums\RulesToValidators\CrudRules;
use App\Rules\CheckIdempotentKeyRule;
use App\Rules\PaymentResponseValueRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class PaymentValidator
{
    private const ORDER_COLUMNS = [
        'user_id',
        'course_id',
        'payment_method',
        'value_paid',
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
            'transaction_id' => 'sometimes|string|nullable',
            'idempotency_key' => ['sometimes', 'nullable', 'string', new CheckIdempotentKeyRule],
            'payment_method' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    // Aceita enum direto (DTO ja converteu via tryFrom)
                    if (!is_array($value) && PaymentMethod::tryFrom($value) instanceof PaymentMethod) {
                        return;
                    }

                    if (is_array($value) && collect($value)->every(
                            fn ($v) => $v instanceof PaymentMethod
                                || (is_string($v) && PaymentMethod::tryFrom($v) instanceof PaymentMethod))
                    ){
                        return;
                    }

                    $fail('The :attribute must be a payment method or an array of payment methods.');
                }
            ],
            'value_paid' => [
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
            'user_id' => 'required|integer|exists:users,id',
            'course_id' => 'required|integer|exists:courses,id',
            'payment_method' => [
                'required',
                Rule::enum(PaymentMethod::class)
            ],
            'value_paid' => ['required', 'integer', 'min:1', new PaymentResponseValueRule],
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'value_paid' => ['required', 'integer', 'min:1'],
        ];
    }

    public function validate(CrudRules $method, ?PaymentServiceDTO $dto){
        $data = $dto?->toCrudArray() ?? [];

        Validator::make($data, $this->rules[$method->value])->validate();
    }
}
