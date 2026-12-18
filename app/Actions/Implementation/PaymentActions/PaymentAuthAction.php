<?php

namespace App\Actions\Implementation\PaymentActions;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\DTO\Response\Payment\PaymentAuthResponseDTO;
use App\DTO\Service\Payment\PaymentAuthServiceDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Utils\PaymentApiUtils;
use App\Validators\Payment\PaymentAuthApiRequestValidator;
use App\Validators\Payment\PaymentAuthApiResponseValidator;
use Illuminate\Support\Facades\Cache;

class PaymentAuthAction extends PaymentApiUtils implements PaymentAuthActionInterface
{
    private const EXPIRATION_MARGIN = 60;
    private PaymentAuthApiRequestValidator $requestValidator;
    private PaymentAuthApiResponseValidator $responseValidator;
    public function __construct(PaymentAuthApiRequestValidator $requestValidator, PaymentAuthApiResponseValidator $responseValidator){
        $this->requestValidator = $requestValidator;
        $this->responseValidator = $responseValidator;
    }

    public function authenticationToken(PaymentAuthServiceDTO $dto): string
    {
        $this->requestValidator->validate(PaymentApiEndpointsEnum::ACCESS_TOKEN_ENDPOINT, $dto);

        $cacheKey = 'getnet:access_token:' . sha1(config('services.getnet.client_id'));

        if ($cached = Cache::get($cacheKey)) {
            return $cached['access_token'];
        }

        $response = $this->postRequest(PaymentApiEndpointsEnum::ACCESS_TOKEN_ENDPOINT, $dto->toArray(), true);

        $this->handleResponse($response, mustHaveBody: true);

        $dtoResponse = PaymentAuthResponseDTO::fromResponse($response->object());
        $this->responseValidator->validate(PaymentApiEndpointsEnum::ACCESS_TOKEN_ENDPOINT, $dtoResponse);

        $ttl = $dtoResponse->expires_in - self::EXPIRATION_MARGIN;

        if ($ttl > 0) {
            Cache::put($cacheKey, $dtoResponse->toArray(), $ttl);
        }

        return $dtoResponse->access_token;
    }
}
