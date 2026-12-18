<?php

namespace App\Validators;

use App\DTO\Service\CertificateServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CertificateValidator
{
    private array $rules;

    private const ORDER_COLUMNS = [
        'id',
        'user_id',
        'course_id',
        'due_date',
        'created_at',
        'updated_at',
    ];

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
            'supervisor_id' => 'nullable|integer|exists:users,id',
            'certificate_hash' => 'prohibited',
            'is_active' => 'sometimes|nullable|boolean',
            'due_date' => 'sometimes|nullable|date',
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
            'course_id' => [
                'required',
                'integer',
                'exists:courses,id',
            ],
            'is_active' => 'prohibited',
            'due_date' => 'sometimes|nullable|date',
            'supervisor_id' => 'nullable|integer|exists:users,id',
            'certificate_hash' => 'prohibited'
        ];

        $this->rules[CrudRules::UPDATE->value] = [
            'id' => 'required|integer|exists:certificates,id',
            'user_id' => 'missing',
            'course_id' => 'missing',
            'is_active' => 'missing',
            'due_date' => 'sometimes|nullable|date',
            'supervisor_id' => 'sometimes|nullable|integer|exists:users,id',
            'certificate_hash' => 'missing'
        ];

        $this->rules[CustomRules::GET_PUBLIC_CERTIFICATE->value] = [
            'certificate_hash' => 'required|exists:certificates,certificate_hash'
        ];
    }

    public function validate(CertificateServiceDTO $dto, CrudRules|CustomRules $methodToValidate, ?int $id = null){
        $data = $methodToValidate === CrudRules::UPDATE ? $dto->toUpdateArray() : $dto->toArray();
        $rules = $this->rules;

        if ($methodToValidate === CrudRules::UPDATE){
            $data['id'] = $id;
        }

        if ($methodToValidate === CrudRules::CREATE){
            $rules[$methodToValidate->value]['user_id'][] = Rule::unique('certificates', 'user_id')
                ->where(fn ($q) => $q->where('course_id', $data['course_id'])->whereNull('deleted_at'));
        }

        Validator::make($data, $rules[$methodToValidate->value])->validate();
    }
}
