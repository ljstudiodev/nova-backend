<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 200 de GET /dpm/webhooks/v1/subscriptions/{event_name}/events:
 * { status, message, data: [mensagens enviadas] }. Cada mensagem é uma notificação já despachada (ou pendente).
 */
readonly class PaymentGetListAllSubscriptionsWebhookResponseDTO
{
    public function __construct(
        public ?array $notifications, // cada item: notification_id, seller_id, payment_id, subscription_id, event_id, event_name, data, status (pending|success|failure), created_at, updated_at
    ){}

    public static function fromResponse(\stdClass $response): self{
        $data = $response->data ?? null;

        return new self(
            notifications: is_array($data)
                ? array_map(fn ($item) => [
                    'notification_id' => $item->notification_id ?? null,
                    'seller_id' => $item->seller_id ?? null,
                    'payment_id' => $item->payment_id ?? null,
                    'subscription_id' => $item->subscription_id ?? null,
                    'event_id' => $item->event_id ?? null,
                    'event_name' => $item->event_name ?? null,
                    'data' => isset($item->data) ? (array) $item->data : null,
                    'status' => $item->status ?? null,
                    'created_at' => $item->created_at ?? null,
                    'updated_at' => $item->updated_at ?? null,
                ], $data)
                : null,
        );
    }

    public function toArray(): array{
        return [
            'notifications' => $this->notifications,
        ];
    }
}
