<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ExceptionResource extends JsonResource
{
    private const MASK = '********';

    /** Chaves sensiveis que nao contem "password" no nome (comparacao case-insensitive, valor exato). */
    private const SENSITIVE_KEYS = [
        'token', 'access_token', 'refresh_token', 'api_key', 'secret',
        'card_number', 'card_security_code', 'card_expiration_month',
        'card_expiration_year', 'card_cardholder_name',
    ];

    public function toArray($request) :array{
        return [
            'user_id' => auth()->id() ?? null,
            'ip' => app()->runningInConsole() ? '127.0.0.1' : ($request?->getClientIp() ?? null),
            'type' => get_class($this->resource),
            'message' => $this->getMessage(),
            'error' => method_exists($this->resource, 'errors') ? $this->resource->errors() : null,
            'code' => $this->getCode(),
            'method' => app()->runningInConsole() ? 'CLI' : ($request?->method() ?? null),
            'request' => json_encode($request ? self::maskSensitive($request->all()) : null),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'url' => app()->runningInConsole() ? 'http://localhost' : ($request?->fullUrl() ?? null),
            'trace' => $this->getTraceAsString(),
        ];
    }

    /**
     * Mascara senhas e tokens do payload antes de ele ser persistido e devolvido ao front.
     * Percorre arrays aninhados; uma chave sensivel mascara o valor inteiro (inclusive se for array).
     */
    private static function maskSensitive(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && self::isSensitive($key)) {
                $data[$key] = self::MASK;
                continue;
            }

            if (is_array($value)) {
                $data[$key] = self::maskSensitive($value);
            }
        }

        return $data;
    }

    private static function isSensitive(string $key): bool
    {
        $key = strtolower($key);

        return str_contains($key, 'password') || in_array($key, self::SENSITIVE_KEYS, true);
    }
}
