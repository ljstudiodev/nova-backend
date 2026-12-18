<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 201 de POST /dpm/payments-gwproxy/v2/payments/qrcode/pix.
 * qr_code é o "copia e cola"; a Getnet não devolve a imagem do QR Code.
 */
readonly class PaymentPixResponseDTO
{
    public function __construct(
        public ?string $payment_id,
        public ?string $status,
        public ?string $description,
        // additional_data
        public ?string $transaction_id,
        public ?string $qr_code,
        public ?string $qr_code_nfc,
        public ?array $aids,
        public ?string $creation_date_qrcode,
        public ?string $expiration_date_qrcode,
        public ?string $psp_code,
        public ?int $extra_time_qrcode,
        // raiz
        public ?bool $is_split,
        public ?string $idempotency_key,
    ){}

    public static function fromResponse(\stdClass $response): self{
        $additional = $response->additional_data ?? null;

        return new self(
            payment_id: $response->payment_id ?? null,
            status: $response->status ?? null,
            description: $response->description ?? null,
            transaction_id: $additional->transaction_id ?? null,
            qr_code: $additional->qr_code ?? null,
            qr_code_nfc: $additional->qr_code_nfc ?? null,
            aids: $additional->aids ?? null,
            creation_date_qrcode: $additional->creation_date_qrcode ?? null,
            expiration_date_qrcode: $additional->expiration_date_qrcode ?? null,
            psp_code: $additional->psp_code ?? null,
            extra_time_qrcode: $additional->extra_time_qrcode ?? null,
            is_split: $response->is_split ?? null,
            idempotency_key: $response->idempotency_key ?? null,
        );
    }

    public function toArray(): array{
        return [
            'payment_id' => $this->payment_id,
            'status' => $this->status,
            'description' => $this->description,
            'additional_data' => [
                'transaction_id' => $this->transaction_id,
                'qr_code' => $this->qr_code,
                'qr_code_nfc' => $this->qr_code_nfc,
                'aids' => $this->aids,
                'creation_date_qrcode' => $this->creation_date_qrcode,
                'expiration_date_qrcode' => $this->expiration_date_qrcode,
                'psp_code' => $this->psp_code,
                'extra_time_qrcode' => $this->extra_time_qrcode,
            ],
            'is_split' => $this->is_split,
            'idempotency_key' => $this->idempotency_key,
        ];
    }
}
