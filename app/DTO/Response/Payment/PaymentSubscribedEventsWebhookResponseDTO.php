<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 200 de GET /dpm/webhooks/v1/subscriptions-events: { status, message, data: WebhookSubscription[] }.
 */
readonly class PaymentSubscribedEventsWebhookResponseDTO
{
    public function __construct(
        public ?array $subscriptions, // cada item: subscription_id, seller_id, event, callback_url, authentication_type
    ){}

    public static function fromResponse(\stdClass $response): self{
        $data = $response->data ?? null;

        return new self(
            subscriptions: is_array($data)
                ? array_map(fn ($item) => [
                    'subscription_id' => $item->subscription_id ?? null,
                    'seller_id' => $item->seller_id ?? null,
                    'event' => $item->event ?? null,
                    'callback_url' => $item->callback_url ?? null,
                    'authentication_type' => $item->authentication_type ?? null,
                ], $data)
                : null,
        );
    }

    public function toArray(): array{
        return [
            'subscriptions' => $this->subscriptions,
        ];
    }
}
