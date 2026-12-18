<?php

namespace App\DTO\Service\Payment;

/**
 * PATCH /dpm/webhooks/v1/subscriptions/{event_name}/events/{event_id}.
 * event_name e event_id vão no caminho; o body (WebhookNotification) leva idempotency_key, payment_id e status.
 */
readonly class PaymentResendSubscriptionServiceDTO
{
    public function __construct(
        public ?string $event_name, // obrigatório; caminho
        public ?string $event_id, // obrigatório; caminho; uuid
        public ?string $idempotency_key, // obrigatório; uuid; identifica este reenvio
        public ?string $payment_id, // obrigatório; uuid
        public ?string $status, // obrigatório; status com que o evento é reenviado
    ){}

    public static function fromArray(array $data): self{
        return new self(
            event_name: $data['event_name'] ?? null,
            event_id: $data['event_id'] ?? null,
            idempotency_key: $data['idempotency_key'] ?? null,
            payment_id: $data['payment_id'] ?? null,
            status: $data['status'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'event_name' => $this->event_name,
            'event_id' => $this->event_id,
            'idempotency_key' => $this->idempotency_key,
            'payment_id' => $this->payment_id,
            'status' => $this->status,
        ];
    }

    /** Só o que vai no body da requisição. */
    public function body(): array{
        return [
            'idempotency_key' => $this->idempotency_key,
            'payment_id' => $this->payment_id,
            'status' => $this->status,
        ];
    }
}
