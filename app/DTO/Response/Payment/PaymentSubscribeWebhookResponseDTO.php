<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 201 de POST /dpm/webhooks/v1/subscriptions: { status, message, data: WebhookSubscription }.
 * As credenciais são só de escrita, então a Getnet não as devolve.
 */
readonly class PaymentSubscribeWebhookResponseDTO
{
    public function __construct(
        public ?string $subscription_id,
        public ?string $seller_id,
        public ?string $event,
        public ?string $callback_url,
        public ?string $authentication_type,
    ){}

    public static function fromResponse(\stdClass $response): self{
        $data = $response->data ?? null;

        return new self(
            subscription_id: $data->subscription_id ?? null,
            seller_id: $data->seller_id ?? null,
            event: $data->event ?? null,
            callback_url: $data->callback_url ?? null,
            authentication_type: $data->authentication_type ?? null,
        );
    }

    public function toArray(): array{
        return [
            'subscription_id' => $this->subscription_id,
            'seller_id' => $this->seller_id,
            'event' => $this->event,
            'callback_url' => $this->callback_url,
            'authentication_type' => $this->authentication_type,
        ];
    }
}
