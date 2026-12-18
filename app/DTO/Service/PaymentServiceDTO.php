<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use App\Enums\Payment\PaymentTransactionType;

readonly class PaymentServiceDTO
{
    public function __construct(
        public int|array|null    $user_id,
        public int|array|null    $course_id,
        public string|array|null $transaction_id,
        public ?string           $name,
        public ?string           $doc,
        public string|array|null $payment_method,
        public int|array|null    $value_paid,
        public string|array|null $payment_status,
        public ?string           $card_brand,
        public ?string           $card_number,
        public ?int              $installments,
        public int|string|null   $perPage,
        public ?string           $orderColumn,
        public ?OrderDirection   $orderDirection,
        public ?array            $created_at,
        public ?array            $updated_at,
        public ?string           $card_expiration_month = null,
        public ?string           $card_expiration_year = null,
        public ?string           $card_cardholder_name = null,
        public ?string           $card_security_code = null,
        public ?array            $billing_address = null,
        public ?string           $md = null, // autenticação 3DS
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data['user_id'] ?? null,
            course_id: $data['course_id'] ?? null,
            transaction_id: $data['transaction_id'] ?? null,
            name: $data['name'] ?? null,
            doc: $data['doc'] ?? null,
            payment_method: $data['payment_method'] ?? null,
            value_paid: $data['value_paid'] ?? null,
            payment_status: $data['payment_status'] ?? $data['status'] ?? null, // `status` é o filtro da listagem
            card_brand: $data['card_brand'] ?? null,
            card_number: $data['card_number'] ?? null,
            installments: $data['installments'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            card_expiration_month: $data['card_expiration_month'] ?? null,
            card_expiration_year: $data['card_expiration_year'] ?? null,
            card_cardholder_name: $data['card_cardholder_name'] ?? null,
            card_security_code: $data['card_security_code'] ?? null,
            billing_address: $data['billing_address'] ?? null,
            md: $data['md'] ?? null,
        );
    }

    public function toCrudArray(): array{
        return [
            'user_id' => $this->user_id,
            'course_id' => $this->course_id,
            'transaction_id' => $this->transaction_id,
            'name' => $this->name,
            'doc' => $this->doc,
            'payment_method' => $this->payment_method,
            'value_paid' => $this->value_paid,
            'payment_status' => $this->payment_status,
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    public function toCreateAuthorizeArray(): array{
        return [
            'card_brand' => $this->card_brand,
            'card_number' => $this->card_number,
            'number_installments' => $this->installments,
            'card_expiration_month' => $this->card_expiration_month,
            'card_expiration_year' => $this->card_expiration_year,
            'card_cardholder_name' => $this->card_cardholder_name,
            'card_security_code' => $this->card_security_code,
            'amount' => $this->value_paid,
            'payment_method' => $this->payment_method,
            'transaction_type' => $this->installments > 1
                ? PaymentTransactionType::INSTALL_NO_INTEREST->value
                : PaymentTransactionType::FULL->value,
        ];
    }
}
