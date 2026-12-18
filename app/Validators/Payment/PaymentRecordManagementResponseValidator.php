<?php

namespace App\Validators\Payment;

use App\DTO\Response\Payment\PaymentGetByIdempotentKeyResponseDTO;
use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Enums\Payment\PaymentStatus;
use App\Rules\CheckIdempotentKeyRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PaymentRecordManagementResponseValidator
{
    private array $rules;
    public function __construct(){
        $this->rules[PaymentApiEndpointsEnum::PAYMENT_GET_TRANSACTION->value] = $this->getTransactionRules();
    }

    public function validate(PaymentApiEndpointsEnum $api, PaymentGetTransactionResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->rules[$api->value])->validate();
    }

    public function validateByIdempotencyKey(PaymentApiEndpointsEnum $api, PaymentGetByIdempotentKeyResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->getTransactionByKeyRules())->validate();
    }

    /**
     * A documentação não marca campos obrigatórios na resposta. Exigimos só o payment_id (precisa existir
     * no nosso banco) e o status (sem ele não há como saber o resultado); o resto é conferido só quando vem.
     * O status precisa ser um dos documentados, que são os aceitos pela coluna payments.status.
     */
    private function getTransactionRules(): array{
        return [
            'payment_id' => ['required', 'string', 'exists:payments,transaction_id'],
            'order_id' => ['nullable', 'string'],
            'status' => ['required', 'string', Rule::in(PaymentStatus::toArray())],

            'payment' => ['nullable', 'array'],
            'payment.payment_method' => ['nullable', 'string'],
            'payment.save_card_data' => ['nullable', 'boolean'],
            'payment.transaction_type' => ['nullable', 'string'],
            'payment.number_installments' => ['nullable', 'integer'],
            'payment.soft_descriptor' => ['nullable', 'string'],
            'payment.dynamic_mcc' => ['nullable', 'string'],

            'payment.card' => ['nullable', 'array'],
            'payment.card.brand' => ['nullable', 'string'],
            'payment.card.expiration_month' => ['nullable', 'string'],
            'payment.card.expiration_year' => ['nullable', 'string'],

            'records' => ['nullable', 'array', 'list'],
            'records.*' => ['array'],
            'records.*.rel' => ['nullable', 'string'],
            'records.*.registered_at' => ['nullable', 'string'],
            'records.*.idempotency_key' => ['nullable', 'string'],
            'records.*.country' => ['nullable', 'string'],
            'records.*.tenant' => ['nullable', 'string'],
            'records.*.authorization_code' => ['nullable', 'string'],
            'records.*.href' => ['nullable', 'string'],
        ];
    }


    /** Mesma postura da consulta por payment_id: só exigimos o que permite identificar e ler o histórico. */
    private function getTransactionByKeyRules(): array{
        return [
            'idempotency_key' => ['required', 'string', new CheckIdempotentKeyRule],
            'payment_id' => ['nullable', 'string', 'exists:payments,transaction_id'],
            'status' => ['required', 'string', Rule::in(PaymentStatus::toArray())],
            'rel' => ['nullable', 'string'],
            'registered_at' => ['nullable', 'string'],

            'items' => ['required', 'array', 'list'],
            'items.*.type' => ['nullable', 'string'],
            'items.*.rel' => ['nullable', 'string'],
            'items.*.content' => ['nullable', 'array'],
            'items.*.registered_at' => ['nullable', 'string'],
            'items.*.items' => ['nullable', 'array'],
            'items.*.items.*.type' => ['nullable', 'string'],
            'items.*.items.*.content' => ['nullable', 'array'],
        ];
    }
}
