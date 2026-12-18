<?php

namespace App\Validators\Payment;

use App\DTO\Response\Payment\PaymentAuthResponseDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Enums\RulesToValidators\Payment\Response\PaymentAuthResponseValidatorsEnum;
use Illuminate\Support\Facades\Validator;

class PaymentAuthApiResponseValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[PaymentApiEndpointsEnum::ACCESS_TOKEN_ENDPOINT->value] = [
            'access_token' => 'required|string',
            'scope' => 'required|string',
            'token_type' => 'required|string',
            'expires_in' => 'required|integer',
        ];
    }

    public function validate(PaymentApiEndpointsEnum $validator, PaymentAuthResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->rules[$validator->value])->validate();
    }
}
