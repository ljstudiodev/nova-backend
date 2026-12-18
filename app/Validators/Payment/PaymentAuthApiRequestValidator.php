<?php

namespace App\Validators\Payment;

use App\DTO\Service\Payment\PaymentAuthServiceDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Enums\Payment\PaymentGrantType;
use App\Enums\RulesToValidators\Payment\SendRequest\PaymentAuthValidators;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Enum;

class PaymentAuthApiRequestValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[PaymentApiEndpointsEnum::ACCESS_TOKEN_ENDPOINT->value] = [
            'grant_type' => ['required', new Enum(PaymentGrantType::class)],
        ];
    }

    public function validate(PaymentApiEndpointsEnum $validator, PaymentAuthServiceDTO $dto): void{
        Validator::make($dto->toArray(), $this->rules[$validator->value])->validate();
    }
}
