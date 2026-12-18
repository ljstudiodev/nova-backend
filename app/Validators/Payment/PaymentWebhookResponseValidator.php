<?php

namespace App\Validators\Payment;

use App\DTO\Response\Payment\PaymentGetListAllSubscriptionsWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentGetSubscriptionWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentResendSubscriptionResponseDTO;
use App\DTO\Response\Payment\PaymentSubscribedEventsWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentSubscribeWebhookResponseDTO;
use App\Enums\Payment\PaymentWebhookEvent;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PaymentWebhookResponseValidator
{
    public function validateSubscribeResponse(PaymentSubscribeWebhookResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->subscribeRules())->validate();
    }

    public function validateGetSubscriptionResponse(PaymentGetSubscriptionWebhookResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->getSubscriptionRules())->validate();
    }

    public function validateResendNotificationResponse(PaymentResendSubscriptionResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->resendNotificationRules())->validate();
    }

    public function validateGetAllSubscriptionsResponse(PaymentGetListAllSubscriptionsWebhookResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->getAllSubscriptionsRules())->validate();
    }

    public function getListSubscribedEvents(PaymentSubscribedEventsWebhookResponseDTO $dto): void{
        Validator::make($dto->toArray(), $this->getSubscriptionEventsRules())->validate();
    }

    /** O subscription_id identifica a inscrição para consultar ou remover depois, então é exigido. */
    private function subscribeRules(): array{
        return $this->subscriptionRules();
    }

    /** Mesmo formato da resposta da inscrição. */
    private function getSubscriptionRules(): array{
        return $this->subscriptionRules();
    }

    /** O status é o do evento reenviado; sem ele não há como saber o resultado. */
    private function resendNotificationRules(): array{
        return [
            'event_id' => ['nullable', 'string'],
            'notification_id' => ['nullable', 'string'],
            'payment_id' => ['nullable', 'string'],
            'subscription_id' => ['nullable', 'string'],
            'event_name' => ['nullable', 'string'],
            'status' => ['required', 'string'],
            'message' => ['nullable', 'array'],
            'created_at' => ['nullable', 'string'],
            'updated_at' => ['nullable', 'string'],
        ];
    }

    private function getSubscriptionEventsRules(): array{
        $rules = ['subscriptions' => ['nullable', 'array', 'list']];

        foreach ($this->subscriptionRules() as $field => $fieldRules) {
            $rules['subscriptions.*.' . $field] = $fieldRules;
        }

        return $rules;
    }

    private function subscriptionRules(): array{
        return [
            'subscription_id' => ['required', 'string'],
            'seller_id' => ['nullable', 'string'],
            'event' => ['required', 'string', Rule::enum(PaymentWebhookEvent::class)],
            'callback_url' => ['nullable', 'string'],
            'authentication_type' => ['nullable', 'string'],
        ];
    }

    /** Para reenviar uma mensagem é preciso o event_id e o status dela, então os dois são exigidos. */
    private function getAllSubscriptionsRules(): array{
        return [
            'notifications' => ['nullable', 'array', 'list'],
            'notifications.*.event_id' => ['required', 'string'],
            'notifications.*.status' => ['required', 'string', Rule::in(['pending', 'success', 'failure'])],
            'notifications.*.notification_id' => ['nullable', 'string'],
            'notifications.*.seller_id' => ['nullable', 'string'],
            'notifications.*.payment_id' => ['nullable', 'string'],
            'notifications.*.subscription_id' => ['nullable', 'string'],
            'notifications.*.event_name' => ['nullable', 'string'],
            'notifications.*.data' => ['nullable', 'array'],
            'notifications.*.created_at' => ['nullable', 'string'],
            'notifications.*.updated_at' => ['nullable', 'string'],
        ];
    }
}
