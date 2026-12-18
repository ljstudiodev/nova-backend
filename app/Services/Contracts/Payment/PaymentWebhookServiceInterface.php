<?php

namespace App\Services\Contracts\Payment;

use App\DTO\Response\Payment\PaymentWebhookResponseDTO;
use App\DTO\Service\Payment\PaymentWebhookServiceDTO;

interface PaymentWebhookServiceInterface
{
    public function subscribe(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO;
    public function getSubscription(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO;
    public function unsubscribe(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO;
    public function getListAllSubscriptions(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO;
    public function resendNotificationEvent(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO;
    public function getListSubscribedEvents(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO;
}
