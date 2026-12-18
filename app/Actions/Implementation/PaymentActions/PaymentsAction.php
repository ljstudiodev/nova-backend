<?php

namespace App\Actions\Implementation\PaymentActions;

use App\Actions\Contracts\PaymentsActionInterface;
use App\DTO\Response\Payment\PaymentAdjustmentResponseDTO;
use App\DTO\Response\Payment\PaymentCancelResponseDTO;
use App\DTO\Response\Payment\PaymentCaptureResponseDTO;
use App\DTO\Response\Payment\PaymentContinue3DSResponseDTO;
use App\DTO\Response\Payment\PaymentCreateAuthorizeResponseDTO;
use App\DTO\Response\Payment\PaymentInit3DSResponseDTO;
use App\DTO\Response\Payment\PaymentInvoiceResponseDTO;
use App\DTO\Response\Payment\PaymentPixResponseDTO;
use App\DTO\Response\Payment\PaymentValidate3DSResponseDTO;
use App\DTO\Service\Payment\PaymentAdjustmentServiceDTO;
use App\DTO\Service\Payment\PaymentCancelServiceDTO;
use App\DTO\Service\Payment\PaymentCaptureServiceDTO;
use App\DTO\Service\Payment\PaymentContinue3DSServiceDTO;
use App\DTO\Service\Payment\PaymentCreateAuthorizeServiceDTO;
use App\DTO\Service\Payment\PaymentInit3DSServiceDTO;
use App\DTO\Service\Payment\PaymentInvoiceServiceDTO;
use App\DTO\Service\Payment\PaymentPixServiceDTO;
use App\DTO\Service\Payment\PaymentValidate3DSServiceDTO;
use App\DTO\Response\Payment\PaymentCardTokenResponseDTO;
use App\DTO\Service\Payment\PaymentCardTokenServiceDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Utils\PaymentApiUtils;
use App\Validators\Payment\PaymentApiRequestValidator;
use App\Validators\Payment\PaymentApiResponseValidator;

class PaymentsAction extends PaymentApiUtils implements PaymentsActionInterface
{
    private PaymentApiRequestValidator $requestValidator;
    private PaymentApiResponseValidator $responseValidator;

    public function __construct(PaymentApiRequestValidator $requestValidator, PaymentApiResponseValidator $responseValidator){
        $this->requestValidator = $requestValidator;
        $this->responseValidator = $responseValidator;
    }

    /**
     * @param PaymentCreateAuthorizeServiceDTO $dto
     * @return PaymentCreateAuthorizeResponseDTO
     */
    public function createAuthorize(PaymentCreateAuthorizeServiceDTO $dto): PaymentCreateAuthorizeResponseDTO
    {
        $body = $this->requestValidator->validateAuthorizeRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENTS_CREATE_AUTHORIZE_ENDPOINT, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentCreateAuthorizeResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateAuthorizeResponse($dtoResponse);

        return $dtoResponse;
    }

    /**
     * @param PaymentCancelServiceDTO $dto
     * @return PaymentCancelResponseDTO
     */
    public function cancel(PaymentCancelServiceDTO $dto): PaymentCancelResponseDTO
    {
        $body = $this->requestValidator->validateCancelRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENT_CANCEL, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentCancelResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateCancelResponse($dtoResponse);
        return $dtoResponse;
    }

    /**
     * @param PaymentAdjustmentServiceDTO $dto
     * @return PaymentAdjustmentResponseDTO
     */
    public function adjustment(PaymentAdjustmentServiceDTO $dto): PaymentAdjustmentResponseDTO
    {
        $body = $this->requestValidator->validateAdjustmentRequest($dto);
        $response = $this->patchRequest(PaymentApiEndpointsEnum::PAYMENTS_CREATE_AUTHORIZE_ENDPOINT, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentAdjustmentResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateAdjustmentResponse($dtoResponse);
        return $dtoResponse;
    }

    public function capture(PaymentCaptureServiceDTO $dto): PaymentCaptureResponseDTO
    {
        $body = $this->requestValidator->validateCaptureRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENT_CAPTURE, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentCaptureResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateCaptureResponse($dtoResponse);
        return $dtoResponse;
    }

    public function invoice(PaymentInvoiceServiceDTO $dto): PaymentInvoiceResponseDTO
    {
        $body = $this->requestValidator->validateInvoiceRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENT_INVOICE, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentInvoiceResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateInvoiceResponse($dtoResponse);
        return $dtoResponse;
    }

    public function pix(PaymentPixServiceDTO $dto): PaymentPixResponseDTO
    {
        $body = $this->requestValidator->validatePixRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENT_PIX, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentPixResponseDTO::fromResponse($response->object());
        $this->responseValidator->validatePixResponse($dtoResponse);
        return $dtoResponse;
    }

    public function tokenizeCard(PaymentCardTokenServiceDTO $dto): PaymentCardTokenResponseDTO{
        $body = $this->requestValidator->validateCardTokenRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::CARD_TOKEN, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentCardTokenResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateCardTokenResponse($dtoResponse);
        return $dtoResponse;
    }

    public function init3DS(PaymentInit3DSServiceDTO $dto): PaymentInit3DSResponseDTO{
        $body = $this->requestValidator->validateInit3DSRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENT_INIT_3DS, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentInit3DSResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateInit3DSResponse($dtoResponse);
        return $dtoResponse;
    }

    public function continue3DS(PaymentContinue3DSServiceDTO $dto): PaymentContinue3DSResponseDTO{
        $body = $this->requestValidator->validateContinue3DSRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENTS_CONTINUE_3DS, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentContinue3DSResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateContinue3DSResponse($dtoResponse);
        return $dtoResponse;
    }

    public function validate3DS(PaymentValidate3DSServiceDTO $dto): PaymentValidate3DSResponseDTO
    {
        $body = $this->requestValidator->validateValidate3DSRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENTS_VALIDATE_3DS, $body);
        $this->handleResponse($response, true);

        $dtoResponse = PaymentValidate3DSResponseDTO::fromResponse($response->object());
        $this->responseValidator->validateValidate3DSResponse($dtoResponse);
        return $dtoResponse;
    }
}
