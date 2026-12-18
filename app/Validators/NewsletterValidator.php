<?php

namespace App\Validators;

use App\DTO\Service\NewsletterServiceDTO;
use App\Enums\RoleNames;
use App\Enums\RulesToValidators\CrudRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class NewsletterValidator
{
    private const ORDER_COLUMNS = [
        'id',
        'user_id',
        'title',
        'content',
        'media_path',
        'created_at',
        'updated_at',
    ];
    private array $rules;
    public function __construct()
    {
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
            'title' => 'sometimes|nullable|string',
            'content' => 'sometimes|nullable|string',
            'is_active' => 'sometimes|nullable|boolean',
            'role' => ['sometimes', 'nullable', 'string', Rule::enum(RoleNames::class)],
            'tenant_id' => 'sometimes|nullable|integer|exists:tenants,id',
            'subscriber_id' => 'required|integer|exists:users,id',
            'customer_id' => 'sometimes|nullable|integer|exists:customers,id',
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
                Rule::in(self::ORDER_COLUMNS)
            ],
            'created_at' => 'sometimes|nullable|array',
            'created_at.*' => 'date',
            'updated_at' => 'sometimes|nullable|array',
            'updated_at.*' => 'date',
        ];

        $this->rules[CrudRules::CREATE->value] = [
            'user_id' => 'required|integer|exists:users,id',
            'title' => 'required|string',
            'content' => 'required|string',
            'is_active' => 'required|boolean',
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'user_id' => 'missing',
            'subscriber_id' => 'missing',
            'title' => 'sometimes|string',
            'content' => 'sometimes|string',
            'remove_media' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ];
    }

    public function validate(CrudRules $method, ?NewsletterServiceDTO $dto = null): void{
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? $dto?->toUpdateArray()
            : $dto?->toArray();

        Validator::make($data, $rules[$method->value])->validate();
    }
}
