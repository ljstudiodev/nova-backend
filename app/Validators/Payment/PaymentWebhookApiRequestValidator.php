<?php

namespace App\Validators\Payment;

use App\DTO\Service\Payment\PaymentGetSubscriptionWebhookServiceDTO;
use App\DTO\Service\Payment\PaymentResendSubscriptionServiceDTO;
use App\DTO\Service\Payment\PaymentSubscribeWebhookServiceDTO;
use App\Enums\Payment\PaymentWebhookEvent;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PaymentWebhookApiRequestValidator
{
    /** Devolve o body sem os campos vazios: a Getnet não aceita credenciais nulas. */
    public function validateSubscribeRequest(PaymentSubscribeWebhookServiceDTO $dto): array{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->subscribeRules())->validate();

        return $body;
    }

    public function validateGetSubscription(PaymentGetSubscriptionWebhookServiceDTO $dto): void{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->getSubscriptionRules())->validate();
    }

    public function validateResentNotification(PaymentResendSubscriptionServiceDTO $dto): void{
        $body = $this->withoutEmpty($dto->toArray());
        Validator::make($body, $this->resendNotificationRules())->validate();
    }

    private function withoutEmpty(array $data): array{
        $isList = array_is_list($data);

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $value = $this->withoutEmpty($value);
            }

            if ($value === null || $value === []) {
                unset($data[$key]);
            }
        }

        return $isList ? array_values($data) : $data;
    }

    /** O evento e o tipo de autenticação definem quais credenciais são obrigatórias. */
    private function subscribeRules(): array{
        return [
            'callback_url' => ['required', 'string', 'max:2048', 'url:https'],
            'event' => ['required', 'string', Rule::enum(PaymentWebhookEvent::class)],
            'authentication_type' => ['required', 'string', Rule::in(['user_credentials', 'oauth'])],
            'authentication_data' => ['required', 'array'],
            'authentication_data.user' => ['required_if:authentication_type,user_credentials', 'string'],
            'authentication_data.password' => ['required_if:authentication_type,user_credentials', 'string'],
            'authentication_data.oauth_url' => ['required_if:authentication_type,oauth', 'string', 'url'],
            'authentication_data.client_id' => ['required_if:authentication_type,oauth', 'string'],
            'authentication_data.client_secret' => ['required_if:authentication_type,oauth', 'string'],
            'authentication_data.credentials_location' => ['nullable', 'string', Rule::in(['basic_auth_header', 'body'])],
            'authentication_data.token_key_name' => ['nullable', 'string'],
        ];
    }

    /** event_name vai no caminho; o resto são filtros da listagem de mensagens. */
    private function getSubscriptionRules(): array{
        return [
            'event_name' => ['required', 'string', Rule::enum(PaymentWebhookEvent::class)],
            'notification_id' => ['nullable', 'string', 'uuid'],
            'payment_id' => ['nullable', 'string', 'uuid'],
            'status' => ['nullable', 'string', Rule::in(['pending', 'success', 'failure'])],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            // a doc limita a listagem a 1000 mensagens
            'limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'string'],
            'sort_type' => ['nullable', 'string', Rule::in(['ASC', 'DESC'])],
        ];
    }

    private function resendNotificationRules(): array{
        return [
            'event_name' => ['required', 'string', Rule::enum(PaymentWebhookEvent::class)],
            'event_id' => ['required', 'string', 'uuid'],
            'idempotency_key' => ['required', 'string', 'uuid'],
            'payment_id' => ['required', 'string', 'uuid'],
            'status' => ['required', 'string'],
        ];
    }
}
