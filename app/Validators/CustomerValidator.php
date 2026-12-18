<?php

namespace App\Validators;

use App\DTO\Service\CustomerServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CustomerValidator
{
    private const ORDER_COLUMNS = [
        'id',
        'tenant_id',
        'company_alias',
        'company_name',
        'company_doc',
        'phone',
        'site',
        'country_id',
        'state',
        'city',
        'zipcode',
        'address',
        'created_at',
        'updated_at',
    ];

    private array $rules = [];
    public function __construct(){

        $this->rules[CrudRules::GET->value] = [
            'tenant_id' => [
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
            'company_alias' => 'sometimes|nullable|string',
            'company_name' => 'sometimes|nullable|string',
            'company_doc' => "sometimes|nullable|string",
            'phone' => 'sometimes|nullable|string',
            'site' => 'sometimes|nullable|string',
            'country_id' => [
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
            'state' => 'sometimes|nullable|string',
            'city' => 'sometimes|nullable|string',
            'zipcode' => 'sometimes|nullable|string',
            'address' => 'sometimes|nullable|string',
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
            'tenant_id' => 'required|integer|exists:tenants,id',
            'company_alias' => 'required|string',
            'company_name' => 'required|string',
            'company_doc' => 'required|string|unique:customers,company_doc',
            'phone' => 'nullable|string',
            'site' => 'nullable|string',
            'country_id' => 'required|integer|exists:countries,id',
            'state' => 'nullable|string',
            'city' => 'nullable|string',
            'zipcode' => 'required|string',
            'address' => 'required|string'
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'tenant_id' => 'missing',
            'company_alias' => 'sometimes|string',
            'company_name' => 'sometimes|string',
            'company_doc' => [
                "sometimes",
                "string"
            ],
            'phone' => 'sometimes|nullable|string',
            'site' => 'sometimes|nullable|string',
            'country_id' => 'sometimes|integer|exists:countries,id',
            'state' => 'sometimes|nullable|string',
            'city' => 'sometimes|nullable|string',
            'zipcode' => 'sometimes|string',
            'address' => 'sometimes|string',
        ];
    }

    public function validate(CrudRules $method, ?CustomerServiceDTO $dto, ?int $id = null): void{
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::UPDATE){
            $rules[$method->value]['company_doc'][] = Rule::unique('customers', 'company_doc')->ignore($id);
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
