<?php

namespace App\Services\Implementation\Payment;

use App\Actions\Contracts\PaymentWebhookActionInterface;
use App\DTO\Response\Payment\PaymentWebhookResponseDTO;
use App\DTO\Service\Payment\PaymentGetSubscriptionWebhookServiceDTO;
use App\DTO\Service\Payment\PaymentResendSubscriptionServiceDTO;
use App\DTO\Service\Payment\PaymentSubscribeWebhookServiceDTO;
use App\DTO\Service\Payment\PaymentWebhookServiceDTO;
use App\Enums\Payment\PaymentWebhookEvent;
use App\Services\Contracts\Payment\PaymentWebhookServiceInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PaymentWebhookService implements PaymentWebhookServiceInterface
{
    private PaymentWebhookActionInterface $action;
    public function __construct(PaymentWebhookActionInterface $action){
        $this->action = $action;
    }

    /**
     * Inscreve os eventos que ainda não estão inscritos (a Getnet recusa repetidos com 422).
     * A falha de um evento não impede os demais. Para trocar URL ou senha é preciso remover e inscrever de novo.
     */
    public function subscribe(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO
    {
        $events = $this->eventsToSubscribe($dtoService);
        $registered = $this->registeredEvents();
        $subscribed = $alreadySubscribed = $failed = [];

        foreach ($events as $event) {
            if (in_array($event, $registered, true)) {
                $alreadySubscribed[] = $event;
                continue;
            }

            try {
                $this->action->subscribe(PaymentSubscribeWebhookServiceDTO::fromArray([
                    'callback_url' => $dtoService->url ?? config('services.getnet.webhook_url'),
                    'event' => $event,
                    'authentication_type' => $dtoService->authentication_type ?? 'user_credentials',
                    'user' => $dtoService->getnet_user ?? config('services.getnet.webhook_user'),
                    'password' => $dtoService->getnet_password ?? config('services.getnet.webhook_password'),
                ]));
                $subscribed[] = $event;
            } catch (HttpExceptionInterface|ConnectionException $exception) {
                Log::warning('Getnet webhook subscription failed', ['event' => $event, 'error' => $exception->getMessage()]);
                $failed[$event] = $exception->getMessage();
            }
        }

        return PaymentWebhookResponseDTO::fromResponse((object) [
            'subscribed' => $subscribed,
            'already_subscribed' => $alreadySubscribed,
            'failed' => $failed,
        ]);
    }

    public function getSubscription(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO
    {
        $response = $this->action->getSubscription($this->subscriptionDto($dtoService));

        return PaymentWebhookResponseDTO::fromResponse((object) ['subscription' => $response->toArray()]);
    }

    public function unsubscribe(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO
    {
        $this->action->unsubscribe($this->subscriptionDto($dtoService));

        return PaymentWebhookResponseDTO::fromResponse((object) ['unsubscribed' => $dtoService->event_name]);
    }

    /** Mensagens que a Getnet enviou (ou tentou enviar) de um evento. */
    public function getListAllSubscriptions(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO
    {
        $response = $this->action->getListAllSubscriptions($this->subscriptionDto($dtoService));

        return PaymentWebhookResponseDTO::fromResponse((object) ['notifications' => $response->notifications ?? []]);
    }

    public function resendNotificationEvent(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO
    {
        $response = $this->action->resendNotificationEvent(PaymentResendSubscriptionServiceDTO::fromArray(array_merge(
            $dtoService->toArray(),
            // cada pedido de reenvio tem a própria chave
            ['idempotency_key' => $dtoService->idempotency_key ?? (string) Str::uuid()],
        )));

        return PaymentWebhookResponseDTO::fromResponse((object) ['notification' => $response->toArray()]);
    }

    public function getListSubscribedEvents(PaymentWebhookServiceDTO $dtoService): PaymentWebhookResponseDTO
    {
        $response = $this->action->getListSubscribedEvents();

        return PaymentWebhookResponseDTO::fromResponse((object) ['subscriptions' => $response->subscriptions ?? []]);
    }

    private function subscriptionDto(PaymentWebhookServiceDTO $dtoService): PaymentGetSubscriptionWebhookServiceDTO
    {
        return PaymentGetSubscriptionWebhookServiceDTO::fromArray($dtoService->toArray());
    }

    /** Valida os nomes antes de chamar a Getnet, para não parar no meio com parte já inscrita. */
    private function eventsToSubscribe(PaymentWebhookServiceDTO $dtoService): array
    {
        $events = $dtoService->events ?: array_column(PaymentWebhookEvent::firstWave(), 'value');

        $unknown = array_filter($events, fn ($event) => PaymentWebhookEvent::tryFrom((string) $event) === null);

        if ($unknown !== []) {
            throw ValidationException::withMessages(['events' => 'Unknown webhook event: ' . implode(', ', $unknown)]);
        }

        return array_values(array_unique($events));
    }

    /** Se a listagem falhar, segue sem ela: os repetidos aparecem em "failed". */
    private function registeredEvents(): array
    {
        try {
            return array_column($this->action->getListSubscribedEvents()->subscriptions ?? [], 'event');
        } catch (HttpExceptionInterface $exception) {
            Log::warning('Could not list Getnet webhook subscriptions', ['error' => $exception->getMessage()]);

            return [];
        }
    }
}
