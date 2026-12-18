<?php

namespace App\DTO\Service\Payment;

/**
 * Body de POST /dpm/webhooks/v1/subscriptions (WebhookSubscription).
 * A autenticação é a que a Getnet usa ao chamar a nossa URL: user_credentials (Basic) ou oauth.
 * O seller_id vai no header x-seller-id, não no body.
 */
readonly class PaymentSubscribeWebhookServiceDTO
{
    public function __construct(
        public ?string $callback_url, // obrigatório; URL que a Getnet chama
        public ?string $event, // obrigatório; PaymentWebhookEvent
        public ?string $authentication_type, // obrigatório; user_credentials | oauth
        // authentication_data de user_credentials
        public ?string $user,
        public ?string $password,
        // authentication_data de oauth
        public ?string $oauth_url,
        public ?string $client_id,
        public ?string $client_secret,
        public ?string $credentials_location, // basic_auth_header (padrão) | body
        public ?string $token_key_name, // padrão access_token
    ){}

    public static function fromArray(array $data): self{
        return new self(
            callback_url: $data['callback_url'] ?? null,
            event: $data['event'] ?? null,
            authentication_type: $data['authentication_type'] ?? null,
            user: $data['user'] ?? null,
            password: $data['password'] ?? null,
            oauth_url: $data['oauth_url'] ?? null,
            client_id: $data['client_id'] ?? null,
            client_secret: $data['client_secret'] ?? null,
            credentials_location: $data['credentials_location'] ?? null,
            token_key_name: $data['token_key_name'] ?? null,
        );
    }

    public function toArray(): array{
        $authenticationData = match ($this->authentication_type) {
            'user_credentials' => [
                'user' => $this->user,
                'password' => $this->password,
            ],
            'oauth' => [
                'oauth_url' => $this->oauth_url,
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'credentials_location' => $this->credentials_location,
                'token_key_name' => $this->token_key_name,
            ],
            default => null,
        };

        return [
            'callback_url' => $this->callback_url,
            'event' => $this->event,
            'authentication_type' => $this->authentication_type,
            'authentication_data' => $authenticationData,
        ];
    }
}
