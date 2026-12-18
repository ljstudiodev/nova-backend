<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 201 de POST /dpm/payments-gwproxy/v2/payments/boleto. A documentação não marca campos obrigatórios.
 * boleto.customer e boleto.assignor ficam de fora: são dados pessoais que não precisamos repassar.
 */
readonly class PaymentInvoiceResponseDTO
{
    public function __construct(
        public ?string $seller_id,
        public ?string $payment_guid,
        public ?string $created,
        public ?string $modified,
        public ?string $payment_id,
        public ?int $amount,
        public ?string $currency,
        public ?string $order_id,
        public ?string $status,
        public ?string $received_at,
        // boleto
        public ?string $boleto_id,
        public ?string $boleto_guid,
        public ?string $status_code,
        public ?string $status_label,
        public ?string $our_number,
        public ?string $document_number,
        public ?string $expiration_date,
        public ?string $issue_date,
        public ?string $typeful_line,
        public ?string $bank,
        public ?string $payment_place,
        public ?string $currency_type,
        public ?string $accept,
        public ?string $document_date,
        public ?string $bar_code,
        public ?string $mensagem,
        // _links[]: href, rel, type
        public array $links = [],
        // _id
        public ?string $gateway_id = null,
    ){}

    public static function fromResponse(\stdClass $response): self{
        $boleto = $response->boleto ?? null;

        return new self(
            seller_id: $response->seller_id ?? null,
            payment_guid: $response->payment_guid ?? null,
            created: $response->created ?? null,
            modified: $response->modified ?? null,
            payment_id: $response->payment_id ?? null,
            amount: $response->amount ?? null,
            currency: $response->currency ?? null,
            order_id: $response->order_id ?? null,
            status: $response->status ?? null,
            received_at: $response->received_at ?? null,
            boleto_id: $boleto->boleto_id ?? null,
            boleto_guid: $boleto->boleto_guid ?? null,
            status_code: $boleto->status_code ?? null,
            status_label: $boleto->status_label ?? null,
            our_number: $boleto->our_number ?? null,
            document_number: $boleto->document_number ?? null,
            expiration_date: $boleto->expiration_date ?? null,
            issue_date: $boleto->issue_date ?? null,
            typeful_line: $boleto->typeful_line ?? null,
            bank: $boleto->bank ?? null,
            payment_place: $boleto->payment_place ?? null,
            currency_type: $boleto->currency_type ?? null,
            accept: $boleto->accept ?? null,
            document_date: $boleto->document_date ?? null,
            bar_code: $boleto->bar_code ?? null,
            mensagem: $boleto->mensagem ?? null,
            links: array_map(fn (\stdClass $link) => [
                'href' => $link->href ?? null,
                'rel' => $link->rel ?? null,
                'type' => $link->type ?? null,
            ], $response->_links ?? []),
            gateway_id: $response->_id ?? null,
        );
    }

    public function toArray(): array{
        return [
            'seller_id' => $this->seller_id,
            'payment_guid' => $this->payment_guid,
            'created' => $this->created,
            'modified' => $this->modified,
            'payment_id' => $this->payment_id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'order_id' => $this->order_id,
            'status' => $this->status,
            'received_at' => $this->received_at,
            'boleto' => [
                'boleto_id' => $this->boleto_id,
                'boleto_guid' => $this->boleto_guid,
                'status_code' => $this->status_code,
                'status_label' => $this->status_label,
                'our_number' => $this->our_number,
                'document_number' => $this->document_number,
                'expiration_date' => $this->expiration_date,
                'issue_date' => $this->issue_date,
                'typeful_line' => $this->typeful_line,
                'bank' => $this->bank,
                'payment_place' => $this->payment_place,
                'currency_type' => $this->currency_type,
                'accept' => $this->accept,
                'document_date' => $this->document_date,
                'bar_code' => $this->bar_code,
                'mensagem' => $this->mensagem,
            ],
            '_links' => $this->links,
            '_id' => $this->gateway_id,
        ];
    }
}
