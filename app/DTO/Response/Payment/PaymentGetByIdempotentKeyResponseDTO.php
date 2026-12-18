<?php

namespace App\DTO\Response\Payment;

/**
 * GET /dpm/hub-payment-info/v1/payments/info/{payment_id}/{idempotency_key}
 * Histórico de uma chave de idempotência. A resposta não traz status nem payment_id na raiz:
 * os dois são extraídos do último `response` dos items (inclusive os aninhados, ex.: PIX_CONFIRM).
 */
readonly class PaymentGetByIdempotentKeyResponseDTO
{
    /** Dados de cartão que podem voltar no eco da requisição e não devem circular na aplicação. */
    private const SENSITIVE_KEYS = ['number', 'number_token', 'cardholder_name', 'security_code'];

    public function __construct(
        public ?string $rel,
        public ?string $idempotency_key,
        public ?string $registered_at,
        // items[]: type, rel, content, registered_at, items[]
        public array $items = [],
        // derivados dos items
        public ?string $payment_id = null,
        public ?string $status = null,
    ){}

    public static function fromResponse(\stdClass $response): self{
        $items = self::items($response->items ?? []);

        return new self(
            rel: $response->rel ?? null,
            idempotency_key: $response->idempotency_key ?? null,
            registered_at: $response->registered_at ?? null,
            items: $items,
            payment_id: self::lastResponseValue($items, 'payment_id'),
            status: self::lastResponseValue($items, 'status'),
        );
    }

    public function toArray(): array{
        return [
            'rel' => $this->rel,
            'idempotency_key' => $this->idempotency_key,
            'registered_at' => $this->registered_at,
            'items' => $this->items,
            'payment_id' => $this->payment_id,
            'status' => $this->status,
        ];
    }

    /** Percorre na ordem da resposta, então o evento mais recente sobrescreve os anteriores. */
    private static function lastResponseValue(array $items, string $key): ?string{
        $found = null;

        foreach ($items as $item) {
            if ($item['type'] === 'response' && is_string($item['content'][$key] ?? null)) {
                $found = $item['content'][$key];
            }

            $found = self::lastResponseValue($item['items'], $key) ?? $found;
        }

        return $found;
    }

    /** Um item pode ter content (request/response) ou outros items (ex.: PIX_CONFIRM). */
    private static function items(array $items): array{
        return array_map(fn (\stdClass $item) => [
            'type' => $item->type ?? null,
            'rel' => $item->rel ?? null,
            'content' => ($item->content ?? null) instanceof \stdClass ? self::withoutSensitive($item->content) : null,
            'registered_at' => $item->registered_at ?? null,
            'items' => self::items($item->items ?? []),
        ], array_values(array_filter($items, 'is_object')));
    }

    /** O content é de formato livre: vira array, sem os dados sensíveis do cartão. */
    private static function withoutSensitive(\stdClass|array $content): array{
        $clean = [];

        foreach ((array) $content as $key => $value) {
            if (in_array($key, self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $clean[$key] = is_array($value) || $value instanceof \stdClass ? self::withoutSensitive($value) : $value;
        }

        return $clean;
    }
}
