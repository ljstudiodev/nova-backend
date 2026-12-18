<?php

namespace App\Utils;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\DTO\Service\Payment\PaymentAuthServiceDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Enums\Payment\PaymentGrantType;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentApiUtils
{
    protected function handleResponse(Response $response, bool $mustHaveBody): void
    {
        if (! $response->successful()) {
            Log::warning('Fail on Getnet Gateway Request', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            abort($response->status(), 'Payment Failed.');
        }

        if ($mustHaveBody && ! is_object($response->object())) {
            abort(502, 'Payment Failed.');
        }
    }

    protected function postRequest(PaymentApiEndpointsEnum $endpoint, array $body, ?bool $isBasicAuth = null, array $headers = []): Response{
        return Http::baseUrl(config('services.getnet.pre_domain'))
            ->withHeaders($headers)
            ->when(
                $isBasicAuth,
                fn (PendingRequest $request) => $request->asForm()->withBasicAuth(
                    config('services.getnet.client_id'),
                    config('services.getnet.client_secret'),
                ),
                fn (PendingRequest $request) => $request->asJson()->withToken($this->getAuthToken()),
            )
            ->post($endpoint->value, $body);
    }

    protected function patchRequest(PaymentApiEndpointsEnum $endpoint, array $body, string|array|null $pathParams = null, array $headers = []): Response{
        return Http::baseUrl(config('services.getnet.pre_domain'))
            ->withHeaders($headers)
            ->asJson()->withToken($this->getAuthToken())
            ->patch($this->buildPath($endpoint, $pathParams), $body);
    }

    /**
     * @param string|array|null $pathParams valores que a API espera no fim do caminho, na ordem (ex.: /info/{payment_id}/{idempotency_key})
     * @param array $params query string
     */
    protected function getRequest(PaymentApiEndpointsEnum $endpoint, string|array|null $pathParams = null, array $params = [], array $headers = []): Response{
        return Http::baseUrl(config('services.getnet.pre_domain'))
            ->withHeaders($headers)
            ->acceptJson()
            ->withToken($this->getAuthToken())
            ->get($this->buildPath($endpoint, $pathParams), $params);
    }

    protected function deleteRequest(PaymentApiEndpointsEnum $endpoint, string|array|null $pathParams = null, array $params = [], array $headers = []): Response{
        return Http::baseUrl(config('services.getnet.pre_domain'))
            ->withHeaders($headers)
            ->acceptJson()
            ->withToken($this->getAuthToken())
            ->delete($this->buildPath($endpoint, $pathParams), $params);
    }

    /** Os endpoints de webhook identificam o vendedor pelo header x-seller-id. */
    protected function sellerHeaders(): array{
        return ['x-seller-id' => (string) config('services.getnet.seller_id')];
    }

    private function getAuthToken(): string
    {
        return app(PaymentAuthActionInterface::class)->authenticationToken(
            PaymentAuthServiceDTO::fromArray(['grant_type' => PaymentGrantType::GRANT_TYPE])
        );
    }

    private function buildPath(PaymentApiEndpointsEnum $endpoint, string|array|null $pathParams = null): string{
        $params = (array) ($pathParams ?? []);

        if (! array_is_list($params)) {
            return strtr($endpoint->value, array_combine(
                array_map(fn ($key) => '{' . $key . '}', array_keys($params)),
                array_map(fn ($value) => rawurlencode((string) $value), $params),
            ));
        }

        return $endpoint->value . implode('/', array_map(fn ($param) => rawurlencode((string) $param), $params));
    }
}
