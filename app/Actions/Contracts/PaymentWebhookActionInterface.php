<?php

namespace App\Actions\Contracts;

use App\DTO\Response\Payment\PaymentGetListAllSubscriptionsWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentGetSubscriptionWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentResendSubscriptionResponseDTO;
use App\DTO\Response\Payment\PaymentSubscribedEventsWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentSubscribeWebhookResponseDTO;
use App\DTO\Service\Payment\PaymentGetSubscriptionWebhookServiceDTO;
use App\DTO\Service\Payment\PaymentResendSubscriptionServiceDTO;
use App\DTO\Service\Payment\PaymentSubscribeWebhookServiceDTO;

interface PaymentWebhookActionInterface
{
    public function subscribe(PaymentSubscribeWebhookServiceDTO $dto): PaymentSubscribeWebhookResponseDTO;
    public function getSubscription(PaymentGetSubscriptionWebhookServiceDTO $dto): PaymentGetSubscriptionWebhookResponseDTO;
    public function unsubscribe(PaymentGetSubscriptionWebhookServiceDTO $dto): void;
    public function getListAllSubscriptions(PaymentGetSubscriptionWebhookServiceDTO $dto): PaymentGetListAllSubscriptionsWebhookResponseDTO;
    public function resendNotificationEvent(PaymentResendSubscriptionServiceDTO $dto): PaymentResendSubscriptionResponseDTO;
    public function getListSubscribedEvents(): PaymentSubscribedEventsWebhookResponseDTO;
}
