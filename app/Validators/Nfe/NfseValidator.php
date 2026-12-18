<?php

namespace App\Validators\Nfe;

use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\NfseStatus;
use App\Enums\RulesToValidators\CrudRules;
use App\Rules\CnpjOrCpfRule;
use Illuminate\Support\Facades\Validator;

class NfseValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[CrudRules::GET->value] = [
            'invoice_id' => [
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
            'payment_id' => [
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
            'status' => [
                'sometimes',
                'nullable',
                function ($attribute, $value, $fail) {
                    if (is_array($value) && collect($value)->every(
                            fn ($v) => NfseStatus::tryFrom($v) instanceof NfseStatus)
                    ){
                        return;
                    }

                    if (!is_array($value) && NfseStatus::tryFrom($value) instanceof NfseStatus) {
                        return;
                    }

                    $fail('The :attribute must be a nfse status or an array of nfse statuses.');
                }
            ]
        ];
        $this->rules[CrudRules::CREATE->value] = [
            'payment_id' => 'required|exists:payments,id',
            'invoice_id' => 'prohibited',
            'doc' => [
                'required',
                'numeric',
                new CnpjOrCpfRule()
            ],
            'name' => 'required|string',
            'value' => 'required|numeric',
            'tax' => 'required|numeric',
            'description' => 'required|string',
        ];
        $this->rules[CrudRules::GET_ONE->value] = [
            'invoice_id' => 'required|exists:nfes,invoice_id',
        ];
    }

    public function validate(CrudRules $method, ?NfseServiceDTO $dto): void {
        $data = $dto->toArray();

        Validator::make($data, $this->rules[$method->value])->validate();
    }
}
