<?php

namespace App\DTO\Service\Payment;

/**
 * Entrada de GET, DELETE e GET .../events de /dpm/webhooks/v1/subscriptions/{event_name}.
 * event_name vai no caminho; os demais campos são filtros de query e só valem na listagem de mensagens.
 */
readonly class PaymentGetSubscriptionWebhookServiceDTO
{
    public function __construct(
        public ?string $event_name, // obrigatório; caminho
        public ?string $notification_id, // uuid
        public ?string $payment_id, // uuid
        public ?string $status, // pending | success | failure
        public ?string $start_date, // YYYY-MM-DD
        public ?string $end_date, // YYYY-MM-DD
        public ?int $limit, // padrão 10; no máximo 1000
        public ?int $page, // padrão 1
        public ?string $sort, // padrão updated_at
        public ?string $sort_type, // ASC | DESC
    ){}

    public static function fromArray(array $array): self{
        return new self(
            event_name: $array['event_name'] ?? null,
            notification_id: $array['notification_id'] ?? null,
            payment_id: $array['payment_id'] ?? null,
            status: $array['status'] ?? null,
            start_date: $array['start_date'] ?? null,
            end_date: $array['end_date'] ?? null,
            limit: isset($array['limit']) ? (int) $array['limit'] : null,
            page: isset($array['page']) ? (int) $array['page'] : null,
            sort: $array['sort'] ?? null,
            sort_type: $array['sort_type'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'event_name' => $this->event_name,
            'notification_id' => $this->notification_id,
            'payment_id' => $this->payment_id,
            'status' => $this->status,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'limit' => $this->limit,
            'page' => $this->page,
            'sort' => $this->sort,
            'sort_type' => $this->sort_type,
        ];
    }

    /** Só os filtros, sem o event_name: é o que vai na query string. */
    public function query(): array{
        return array_filter(
            array_diff_key($this->toArray(), ['event_name' => true]),
            fn ($value) => $value !== null
        );
    }
}
