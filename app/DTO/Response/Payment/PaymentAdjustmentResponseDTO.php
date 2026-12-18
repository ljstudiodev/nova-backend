<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 200 de PATCH /dpm/payments-gwproxy/v2/payments (Adjustment), um campo por propriedade.
 * A documentação declara o mesmo model do create (AutorizationResponseDTO).
 * Os comentários indicam o caminho no JSON. A documentação não marca nenhum campo como obrigatório.
 */
readonly class PaymentAdjustmentResponseDTO
{
    public function __construct(
        // raiz da resposta
        public ?string $key_adjustment,
        public ?string $seller_id,
        public ?string $request_id,
        public ?string $payment_id,
        public ?string $order_id,
        public ?string $amount, // em centavos; a resposta devolve como string
        public ?string $currency,
        public ?string $status, // AUTHORIZED|APPROVED|DENIED|ERROR
        public ?string $payment_method,
        public ?string $received_at,
        public ?string $transaction_id,
        public ?string $transaction_link_identifier,
        public ?string $original_transaction_id,
        public ?string $authorized_at,
        public ?string $reason_code,
        public ?string $reason_message,
        public ?string $acquirer,
        public ?string $soft_descriptor,
        public ?string $brand,
        public ?string $authorization_code,
        public ?string $acquirer_transaction_id,
        public ?string $eci,
        public ?string $payment_received_timestamp,
        public ?string $card_id,
        public ?string $merchant_advice_code,
        public ?array $additional_data,

        // cashout
        public ?int $cashout_cashout_amount,

        // boleto
        public ?string $boleto_boleto_id,
        public ?string $boleto_bank,
        public ?string $boleto_status_code,
        public ?string $boleto_status_label,
        public ?string $boleto_typeful_line,
        public ?string $boleto_bar_code,
        public ?string $boleto_issue_date,
        public ?string $boleto_expiration_date,
        public ?string $boleto_our_number,
        public ?string $boleto_document_number,
        public ?array $boleto_links, // JSON: boleto._links, lista de {href, rel, type}

        // boleto.pix
        public ?string $boleto_pix_cod_qrcode,
        public ?string $boleto_pix_cod_url_qrcode,
    ){}

    public static function fromResponse(\stdClass $response): self{
        $cashout = $response->cashout ?? null;
        $boleto = $response->boleto ?? null;
        $pix = $boleto->pix ?? null;

        return new self(
            // raiz da resposta
            key_adjustment: $response->idempotency_key ?? null,
            seller_id: $response->seller_id ?? null,
            request_id: $response->request_id ?? null,
            payment_id: $response->payment_id ?? null,
            order_id: $response->order_id ?? null,
            amount: $response->amount ?? null,
            currency: $response->currency ?? null,
            status: $response->status ?? null,
            payment_method: $response->payment_method ?? null,
            received_at: $response->received_at ?? null,
            transaction_id: $response->transaction_id ?? null,
            transaction_link_identifier: $response->transaction_link_identifier ?? null,
            original_transaction_id: $response->original_transaction_id ?? null,
            authorized_at: $response->authorized_at ?? null,
            reason_code: $response->reason_code ?? null,
            reason_message: $response->reason_message ?? null,
            acquirer: $response->acquirer ?? null,
            soft_descriptor: $response->soft_descriptor ?? null,
            brand: $response->brand ?? null,
            authorization_code: $response->authorization_code ?? null,
            acquirer_transaction_id: $response->acquirer_transaction_id ?? null,
            eci: $response->eci ?? null,
            payment_received_timestamp: $response->payment_received_timestamp ?? null,
            card_id: $response->card_id ?? null,
            merchant_advice_code: $response->merchant_advice_code ?? null,
            additional_data: self::toNestedArray($response->additional_data ?? null),

            // cashout
            cashout_cashout_amount: $cashout->cashout_amount ?? null,

            // boleto
            boleto_boleto_id: $boleto->boleto_id ?? null,
            boleto_bank: $boleto->bank ?? null,
            boleto_status_code: $boleto->status_code ?? null,
            boleto_status_label: $boleto->status_label ?? null,
            boleto_typeful_line: $boleto->typeful_line ?? null,
            boleto_bar_code: $boleto->bar_code ?? null,
            boleto_issue_date: $boleto->issue_date ?? null,
            boleto_expiration_date: $boleto->expiration_date ?? null,
            boleto_our_number: $boleto->our_number ?? null,
            boleto_document_number: $boleto->document_number ?? null,
            boleto_links: self::toNestedArray($boleto->_links ?? null),

            // boleto.pix
            boleto_pix_cod_qrcode: $pix->cod_qrcode ?? null,
            boleto_pix_cod_url_qrcode: $pix->cod_url_qrcode ?? null,
        );
    }

    /** Campos de formato livre continuam como array na aplicação. */
    private static function toNestedArray(mixed $value): ?array{
        return $value === null ? null : json_decode(json_encode($value), true);
    }

    public function toArray(): array{
        return [
            'idempotency_key' => $this->key_adjustment,
            'seller_id' => $this->seller_id,
            'request_id' => $this->request_id,
            'payment_id' => $this->payment_id,
            'order_id' => $this->order_id,
            'amount' => $this->amount,
            'cashout' => [
                'cashout_amount' => $this->cashout_cashout_amount,
            ],
            'currency' => $this->currency,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'received_at' => $this->received_at,
            'transaction_id' => $this->transaction_id,
            'transaction_link_identifier' => $this->transaction_link_identifier,
            'original_transaction_id' => $this->original_transaction_id,
            'authorized_at' => $this->authorized_at,
            'reason_code' => $this->reason_code,
            'reason_message' => $this->reason_message,
            'acquirer' => $this->acquirer,
            'soft_descriptor' => $this->soft_descriptor,
            'brand' => $this->brand,
            'authorization_code' => $this->authorization_code,
            'acquirer_transaction_id' => $this->acquirer_transaction_id,
            'eci' => $this->eci,
            'payment_received_timestamp' => $this->payment_received_timestamp,
            'card_id' => $this->card_id,
            'boleto' => [
                'boleto_id' => $this->boleto_boleto_id,
                'bank' => $this->boleto_bank,
                'status_code' => $this->boleto_status_code,
                'status_label' => $this->boleto_status_label,
                'typeful_line' => $this->boleto_typeful_line,
                'bar_code' => $this->boleto_bar_code,
                'issue_date' => $this->boleto_issue_date,
                'expiration_date' => $this->boleto_expiration_date,
                'our_number' => $this->boleto_our_number,
                'document_number' => $this->boleto_document_number,
                'pix' => [
                    'cod_qrcode' => $this->boleto_pix_cod_qrcode,
                    'cod_url_qrcode' => $this->boleto_pix_cod_url_qrcode,
                ],
                '_links' => $this->boleto_links,
            ],
            'merchant_advice_code' => $this->merchant_advice_code,
            'additional_data' => $this->additional_data,
        ];
    }
}
