<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 200 de GET /dpm/hub-payment-info/v1/payments/info/{payment_id} (Payment Record Management),
 * um campo por propriedade. Os comentários indicam o caminho no JSON.
 *
 * A resposta traz o número completo do cartão e o nome do portador (payment.card.number e
 * payment.card.cardholder_name). Eles ficam de fora de propósito: não guardamos nem repassamos
 * dado de cartão, e o toArray() deste DTO passa por validator e log.
 */
readonly class PaymentGetTransactionResponseDTO
{
    public function __construct(
        // raiz da resposta
        public ?string $payment_id,
        public ?string $order_id,
        public ?string $status, // o exemplo da documentação mostra APPROVED; os demais valores não estão listados
        // payment
        public ?string $payment_method,
        public ?bool $save_card_data,
        public ?string $transaction_type,
        public ?int $number_installments,
        public ?string $soft_descriptor,
        public ?string $dynamic_mcc,
        // payment.card
        public ?string $card_brand,
        public ?string $card_expiration_month,
        public ?string $card_expiration_year,
        // records[]: rel, registered_at, idempotency_key, country, tenant, authorization_code, href
        public array $records = [],
    ){}

    public static function fromResponse(\stdClass $response): self{
        $payment = $response->payment ?? null;
        $card = $payment->card ?? null;

        return new self(
            // raiz da resposta
            payment_id: $response->payment_id ?? null,
            order_id: $response->order_id ?? null,
            status: $response->status ?? null,
            // payment
            payment_method: $payment->payment_method ?? null,
            save_card_data: $payment->save_card_data ?? null,
            transaction_type: $payment->transaction_type ?? null,
            number_installments: $payment->number_installments ?? null,
            soft_descriptor: $payment->soft_descriptor ?? null,
            dynamic_mcc: $payment->dynamic_mcc ?? null,
            // payment.card
            card_brand: $card->brand ?? null,
            card_expiration_month: $card->expiration_month ?? null,
            card_expiration_year: $card->expiration_year ?? null,
            // records[]
            records: array_map(fn (\stdClass $record) => [
                'rel' => $record->rel ?? null,
                'registered_at' => $record->registered_at ?? null,
                'idempotency_key' => $record->idempotency_key ?? null,
                'country' => $record->country ?? null,
                'tenant' => $record->tenant ?? null,
                'authorization_code' => $record->authorization_code ?? null,
                'href' => $record->href ?? null,
            ], array_values(array_filter((array) ($response->records ?? []), 'is_object'))),
        );
    }

    public function toArray(): array {
        return [
            'payment_id' => $this->payment_id,
            'order_id' => $this->order_id,
            'status' => $this->status,
            'payment' => [
                'payment_method' => $this->payment_method,
                'save_card_data' => $this->save_card_data,
                'transaction_type' => $this->transaction_type,
                'number_installments' => $this->number_installments,
                'soft_descriptor' => $this->soft_descriptor,
                'dynamic_mcc' => $this->dynamic_mcc,
                'card' => [
                    'brand' => $this->card_brand,
                    'expiration_month' => $this->card_expiration_month,
                    'expiration_year' => $this->card_expiration_year,
                ],
            ],
            'records' => $this->records,
        ];
    }
}
