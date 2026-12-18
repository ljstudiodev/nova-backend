<?php

namespace App\DTO\Service\Payment;

/**
 * Entrada do PaymentWebhookService. Cada método usa só uma parte dos campos.
 * url e credenciais são opcionais: sem eles, o service usa a configuração (services.getnet.webhook_*).
 */
readonly class PaymentWebhookServiceDTO
{
    public function __construct(
        // inscrição
        public ?string $url = null,
        public ?string $authentication_type = null,
        public ?string $getnet_user = null,
        public ?string $getnet_password = null,
        public ?array $events = null, // subscribe; vazio inscreve a primeira leva
        // consulta, remoção e reenvio
        public ?string $event_name = null,
        public ?string $event_id = null,
        public ?string $idempotency_key = null,
        public ?string $payment_id = null, // payment_id da Getnet
        public ?string $status = null, // na listagem é o da entrega; no reenvio, o do pagamento
        // filtros da listagem de mensagens
        public ?string $notification_id = null,
        public ?string $start_date = null,
        public ?string $end_date = null,
        public ?int $limit = null,
        public ?int $page = null,
        public ?string $sort = null,
        public ?string $sort_type = null,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            url: $data['url'] ?? null,
            authentication_type: $data['authentication_type'] ?? null,
            getnet_user: $data['getnet_user'] ?? null,
            getnet_password: $data['getnet_password'] ?? null,
            events: $data['events'] ?? null,
            event_name: $data['event_name'] ?? null,
            event_id: $data['event_id'] ?? null,
            idempotency_key: $data['idempotency_key'] ?? null,
            payment_id: $data['payment_id'] ?? null,
            status: $data['status'] ?? null,
            notification_id: $data['notification_id'] ?? null,
            start_date: $data['start_date'] ?? null,
            end_date: $data['end_date'] ?? null,
            limit: isset($data['limit']) ? (int) $data['limit'] : null,
            page: isset($data['page']) ? (int) $data['page'] : null,
            sort: $data['sort'] ?? null,
            sort_type: $data['sort_type'] ?? null,
        );
    }

    public function toArray(): array{
        return get_object_vars($this);
    }
}
