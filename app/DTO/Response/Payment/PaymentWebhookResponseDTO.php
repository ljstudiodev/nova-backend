<?php

namespace App\DTO\Response\Payment;

/** Saída do PaymentWebhookService. Só os campos do método chamado vêm preenchidos. */
readonly class PaymentWebhookResponseDTO
{
    public function __construct(
        // subscribe
        public ?array $subscribed = null,
        public ?array $already_subscribed = null,
        public ?array $failed = null, // evento => mensagem
        // unsubscribe
        public ?string $unsubscribed = null,
        // consultas e reenvio
        public ?array $subscription = null,
        public ?array $subscriptions = null,
        public ?array $notifications = null,
        public ?array $notification = null,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            subscribed: $response->subscribed ?? null,
            already_subscribed: $response->already_subscribed ?? null,
            failed: $response->failed ?? null,
            unsubscribed: $response->unsubscribed ?? null,
            subscription: $response->subscription ?? null,
            subscriptions: $response->subscriptions ?? null,
            notifications: $response->notifications ?? null,
            notification: $response->notification ?? null,
        );
    }

    public function toArray(): array{
        return array_filter(get_object_vars($this), fn ($value) => $value !== null);
    }
}
