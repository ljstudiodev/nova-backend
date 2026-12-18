<?php

namespace App\Validators;

use App\DTO\Service\TenantServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Rules\TenantDefaultDeleteRule;
use App\Rules\ValidDnsDomainRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class TenantValidator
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
            'name' => 'sometimes|nullable|string',
            'domain' => 'sometimes|nullable|string',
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
            'name' => 'required|string|unique:tenants,name',
            'domain' => ['required', 'string', new ValidDnsDomainRule()],
            'dominant_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/'
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'name' => [
                'sometimes',
                'string',
            ],
            'domain' => [
                'bail',
                'sometimes',
                'string',
                new ValidDnsDomainRule()
            ],
            'remove_logo' => 'sometimes|boolean',
            'remove_icon' => 'sometimes|boolean',
            'remove_video_intro' => 'sometimes|boolean',
            'dominant_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/'
        ];

        $this->rules[CustomRules::GET_TENANT_BY_USER->value] = [
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
        ];

        // Sem `exists:tenants,id` aqui de propósito: a existência já é garantida
        // pelo findOrFail() no repository antes de chegar na regra de negócio.
        // O que essa validação protege é diferente de existência: o tenant
        // marcado como default nunca pode ser deletado.
        $this->rules[CustomRules::DELETE_TENANT->value] = [
            'id' => [
                'required',
                'integer',
                new TenantDefaultDeleteRule()
            ],
        ];

    }

    public function validate(CrudRules|CustomRules $method, ?TenantServiceDTO $dto, ?int $id = null)
    {
        $rules = $this->rules;
        $data = $method == CrudRules::UPDATE
            ? ($dto?->toUpdateArray() ?? [])
            : ($dto?->toArray() ?? []);

        if ($method == CrudRules::UPDATE) {
            $rules[$method->value]['name'][] = Rule::unique('tenants', 'name')->ignore($id);
        }

        if ($method == CustomRules::GET_TENANT_BY_USER) {
            $data['user_id'] = $id;
        }

        if ($method == CustomRules::DELETE_TENANT) {
            $data['id'] = $id;
        }

        Validator::make($data, $rules[$method->value])->validate();
    }
}
