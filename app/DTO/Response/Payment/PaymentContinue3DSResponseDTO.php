<?php

namespace App\DTO\Response\Payment;

/** Resposta 200 de enrolments-continue. acs_redirect_form: action_url, method, creq, threeDSSessionData. */
readonly class PaymentContinue3DSResponseDTO
{
    public function __construct(
        public ?string $transaction_id,
        public ?string $md,
        public ?int $tx_id,
        public ?string $xid,
        public ?string $status,
        public ?string $protocol,
        public ?string $operation,
        public ?string $redirect_html_template,
        public ?array $acs_redirect_form,
        public ?string $eci,
        public ?string $cavv,
        public ?string $ds_trans_id,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            transaction_id: $response->transaction_id ?? null,
            md: $response->md ?? null,
            tx_id: $response->tx_id ?? null,
            xid: $response->xid ?? null,
            status: $response->status ?? null,
            protocol: $response->protocol ?? null,
            operation: $response->operation ?? null,
            redirect_html_template: $response->redirect_html_template ?? null,
            acs_redirect_form: isset($response->acs_redirect_form) ? (array) $response->acs_redirect_form : null,
            eci: $response->eci ?? null,
            cavv: $response->cavv ?? null,
            ds_trans_id: $response->ds_trans_id ?? null,
        );
    }

    public function toArray(): array{
        return [
            'transaction_id' => $this->transaction_id,
            'md' => $this->md,
            'tx_id' => $this->tx_id,
            'xid' => $this->xid,
            'status' => $this->status,
            'protocol' => $this->protocol,
            'operation' => $this->operation,
            'redirect_html_template' => $this->redirect_html_template,
            'acs_redirect_form' => $this->acs_redirect_form,
            'eci' => $this->eci,
            'cavv' => $this->cavv,
            'ds_trans_id' => $this->ds_trans_id,
        ];
    }
}
