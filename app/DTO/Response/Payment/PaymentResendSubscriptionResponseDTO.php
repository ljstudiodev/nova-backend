<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 200 de PATCH .../events/{event_id}: { status, message, data: WebhookNotificationEventResponse }.
 * O status é o do evento reenviado, não o "success" do envelope.
 */
readonly class PaymentResendSubscriptionResponseDTO
{
    public function __construct(
        public ?string $event_id,
        public ?string $notification_id,
        public ?string $payment_id,
        public ?string $subscription_id,
        public ?string $event_name,
        public ?string $status,
        public ?array $message, // idempotency_key, payment_id, status e seller_id do que foi reenviado
        public ?string $created_at,
        public ?string $updated_at,
    ){}

    public static function fromResponse(\stdClass $response): self{
        $data = $response->data ?? null;

        return new self(
            event_id: $data->event_id ?? null,
            notification_id: $data->notification_id ?? null,
            payment_id: $data->payment_id ?? null,
            subscription_id: $data->subscription_id ?? null,
            event_name: $data->event_name ?? null,
            status: $data->status ?? null,
            message: isset($data->message) ? (array) $data->message : null,
            created_at: $data->created_at ?? null,
            updated_at: $data->updated_at ?? null,
        );
    }

    public function toArray(): array{
        return [
            'event_id' => $this->event_id,
            'notification_id' => $this->notification_id,
            'payment_id' => $this->payment_id,
            'subscription_id' => $this->subscription_id,
            'event_name' => $this->event_name,
            'status' => $this->status,
            'message' => $this->message,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
