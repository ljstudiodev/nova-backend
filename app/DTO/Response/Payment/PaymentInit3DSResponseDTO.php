<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 200 de POST /dpm/security-gwproxy/v2/enrolments-initial (InitialResponseDTO).
 * Os campos HTML devem ser renderizados no navegador do cliente.
 */
readonly class PaymentInit3DSResponseDTO
{
    public function __construct(
        public ?string $transaction_id,
        public ?string $md,
        public ?int $tx_id,
        public ?string $xid,
        public ?string $protocol,
        public ?string $status, // Payment3DSStatus
        public ?string $operation,
        public ?string $tds_method_content,
        public ?string $redirect_html_template,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            transaction_id: $response->transaction_id ?? null,
            md: $response->md ?? null,
            tx_id: $response->tx_id ?? null,
            xid: $response->xid ?? null,
            protocol: $response->protocol ?? null,
            status: $response->status ?? null,
            operation: $response->operation ?? null,
            tds_method_content: $response->tds_method_content ?? null,
            redirect_html_template: $response->redirect_html_template ?? null,
        );
    }

    public function toArray(): array{
        return [
            'transaction_id' => $this->transaction_id,
            'md' => $this->md,
            'tx_id' => $this->tx_id,
            'xid' => $this->xid,
            'protocol' => $this->protocol,
            'status' => $this->status,
            'operation' => $this->operation,
            'tds_method_content' => $this->tds_method_content,
            'redirect_html_template' => $this->redirect_html_template,
        ];
    }
}
