<?php

namespace App\Actions\Implementation\PaymentActions;

use App\Actions\Contracts\PaymentWebhookActionInterface;
use App\DTO\Response\Payment\PaymentGetListAllSubscriptionsWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentGetSubscriptionWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentResendSubscriptionResponseDTO;
use App\DTO\Response\Payment\PaymentSubscribedEventsWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentSubscribeWebhookResponseDTO;
use App\DTO\Service\Payment\PaymentGetSubscriptionWebhookServiceDTO;
use App\DTO\Service\Payment\PaymentResendSubscriptionServiceDTO;
use App\DTO\Service\Payment\PaymentSubscribeWebhookServiceDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Utils\PaymentApiUtils;
use App\Validators\Payment\PaymentWebhookApiRequestValidator;
use App\Validators\Payment\PaymentWebhookResponseValidator;

class PaymentWebhookAction extends PaymentApiUtils implements PaymentWebhookActionInterface
{
    private PaymentWebhookApiRequestValidator $paymentWebhookApiRequestValidator;
    private PaymentWebhookResponseValidator $paymentWebhookResponseValidator;
    public function __construct(
        PaymentWebhookApiRequestValidator $paymentWebhookApiRequestValidator,
        PaymentWebhookResponseValidator $paymentWebhookResponseValidator
    ){
        $this->paymentWebhookApiRequestValidator = $paymentWebhookApiRequestValidator;
        $this->paymentWebhookResponseValidator = $paymentWebhookResponseValidator;
    }

    /**
     * @param PaymentSubscribeWebhookServiceDTO $dto
     * @return PaymentSubscribeWebhookResponseDTO
     */
    public function subscribe(PaymentSubscribeWebhookServiceDTO $dto): PaymentSubscribeWebhookResponseDTO
    {
        $body = $this->paymentWebhookApiRequestValidator->validateSubscribeRequest($dto);
        $response = $this->postRequest(PaymentApiEndpointsEnum::PAYMENTS_WEBHOOK_SUBSCRIPTIONS, $body, null, $this->sellerHeaders());
        $this->handleResponse($response, true);

        $dtoResponse = PaymentSubscribeWebhookResponseDTO::fromResponse($response->object());
        $this->paymentWebhookResponseValidator->validateSubscribeResponse($dtoResponse);
        return $dtoResponse;
    }

    /**
     * @param PaymentGetSubscriptionWebhookServiceDTO $dto
     * @return PaymentGetSubscriptionWebhookResponseDTO
     */
    public function getSubscription(PaymentGetSubscriptionWebhookServiceDTO $dto): PaymentGetSubscriptionWebhookResponseDTO
    {
        $this->paymentWebhookApiRequestValidator->validateGetSubscription($dto);
        $response = $this->getRequest(
            PaymentApiEndpointsEnum::PAYMENTS_WEBHOOK_SUBSCRIPTION,
            ['event_name' => $dto->event_name],
            [],
            $this->sellerHeaders()
        );
        $this->handleResponse($response, true);

        $dtoResponse = PaymentGetSubscriptionWebhookResponseDTO::fromResponse($response->object());
        $this->paymentWebhookResponseValidator->validateGetSubscriptionResponse($dtoResponse);
        return $dtoResponse;
    }

    /**
     * @param PaymentGetSubscriptionWebhookServiceDTO $dto
     * @return void
     */
    public function unsubscribe(PaymentGetSubscriptionWebhookServiceDTO $dto): void
    {
        $this->paymentWebhookApiRequestValidator->validateGetSubscription($dto);
        $response = $this->deleteRequest(
            PaymentApiEndpointsEnum::PAYMENTS_WEBHOOK_SUBSCRIPTION,
            ['event_name' => $dto->event_name],
            [],
            $this->sellerHeaders()
        );
        $this->handleResponse($response, true);
    }

    /**
     * @param PaymentGetSubscriptionWebhookServiceDTO $dto
     * @return PaymentGetListAllSubscriptionsWebhookResponseDTO
     */
    public function getListAllSubscriptions(PaymentGetSubscriptionWebhookServiceDTO $dto): PaymentGetListAllSubscriptionsWebhookResponseDTO
    {
        $this->paymentWebhookApiRequestValidator->validateGetSubscription($dto);
        $response = $this->getRequest(
            PaymentApiEndpointsEnum::PAYMENTS_WEBHOOK_ALL_SUBSCRIPTIONS,
            ['event_name' => $dto->event_name],
            $dto->query(),
            $this->sellerHeaders()
        );
        $this->handleResponse($response, true);

        $dtoResponse = PaymentGetListAllSubscriptionsWebhookResponseDTO::fromResponse($response->object());
        $this->paymentWebhookResponseValidator->validateGetAllSubscriptionsResponse($dtoResponse);
        return $dtoResponse;
    }

    /**
     * @param PaymentResendSubscriptionServiceDTO $dto
     * @return PaymentResendSubscriptionResponseDTO
     */
    public function resendNotificationEvent(PaymentResendSubscriptionServiceDTO $dto): PaymentResendSubscriptionResponseDTO
    {
        $this->paymentWebhookApiRequestValidator->validateResentNotification($dto);
        $response = $this->patchRequest(
            PaymentApiEndpointsEnum::PAYMENTS_WEBHOOK_RESEND_NOTIFICATION,
            $dto->body(),
            ['event_name' => $dto->event_name, 'event_id' => $dto->event_id],
            $this->sellerHeaders()
        );
        $this->handleResponse($response, true);

        $dtoResponse = PaymentResendSubscriptionResponseDTO::fromResponse($response->object());
        $this->paymentWebhookResponseValidator->validateResendNotificationResponse($dtoResponse);
        return $dtoResponse;
    }

    /**
     * @return PaymentSubscribedEventsWebhookResponseDTO
     */
    public function getListSubscribedEvents(): PaymentSubscribedEventsWebhookResponseDTO
    {
        $response = $this->getRequest(PaymentApiEndpointsEnum::PAYMENTS_WEBHOOK_SUBSCRIBED_EVENTS_LIST, null, [], $this->sellerHeaders());
        $this->handleResponse($response, true);

        $dtoResponse = PaymentSubscribedEventsWebhookResponseDTO::fromResponse($response->object());
        $this->paymentWebhookResponseValidator->getListSubscribedEvents($dtoResponse);
        return $dtoResponse;
    }
}
