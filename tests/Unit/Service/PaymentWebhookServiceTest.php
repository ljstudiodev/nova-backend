<?php

namespace Tests\Unit\Service;

use App\Actions\Contracts\PaymentWebhookActionInterface;
use App\DTO\Response\Payment\PaymentGetListAllSubscriptionsWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentGetSubscriptionWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentResendSubscriptionResponseDTO;
use App\DTO\Response\Payment\PaymentSubscribedEventsWebhookResponseDTO;
use App\DTO\Response\Payment\PaymentSubscribeWebhookResponseDTO;
use App\DTO\Service\Payment\PaymentGetSubscriptionWebhookServiceDTO;
use App\DTO\Service\Payment\PaymentResendSubscriptionServiceDTO;
use App\DTO\Service\Payment\PaymentSubscribeWebhookServiceDTO;
use App\DTO\Service\Payment\PaymentWebhookServiceDTO;
use App\Enums\Payment\PaymentWebhookEvent;
use App\Services\Contracts\Payment\PaymentWebhookServiceInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PaymentWebhookServiceTest extends TestCase
{
    private MockInterface $action;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.getnet.webhook_url' => 'https://loja.com/api/webhooks/getnet',
            'services.getnet.webhook_user' => 'getnet',
            'services.getnet.webhook_password' => 'segredo',
        ]);

        $this->action = Mockery::mock(PaymentWebhookActionInterface::class);
        $this->app->instance(PaymentWebhookActionInterface::class, $this->action);
    }

    // --------------------------------------------------------------
    // subscribe
    // --------------------------------------------------------------

    #[Test]
    public function it_subscribes_the_first_wave_with_the_configured_url_and_credentials()
    {
        $this->registered([]);
        $sent = $this->captureSubscriptions();

        $response = $this->service()->subscribe($this->dto());

        $wave = array_column(PaymentWebhookEvent::firstWave(), 'value');
        $this->assertSame($wave, $response->subscribed);
        $this->assertSame([], $response->already_subscribed);
        $this->assertSame([], $response->failed);
        $this->assertSame($wave, array_column($sent->all(), 'event'));
        $this->assertSame([
            'callback_url' => 'https://loja.com/api/webhooks/getnet',
            'event' => $wave[0],
            'authentication_type' => 'user_credentials',
            'authentication_data' => ['user' => 'getnet', 'password' => 'segredo'],
        ], $sent[0]->toArray());
    }

    #[Test]
    public function it_prefers_the_url_and_credentials_of_the_dto()
    {
        $this->registered([]);
        $sent = $this->captureSubscriptions();

        $this->service()->subscribe($this->dto([
            'events' => ['CARD_UPDATE'],
            'url' => 'https://outra.com/webhook',
            'getnet_user' => 'outro',
            'getnet_password' => 'outra',
        ]));

        $this->assertSame('https://outra.com/webhook', $sent[0]->callback_url);
        $this->assertSame('outro', $sent[0]->user);
        $this->assertSame('outra', $sent[0]->password);
    }

    #[Test]
    public function it_skips_the_registered_events_and_ignores_repeated_ones()
    {
        $this->registered(['APPROVED_TRANSACTIONS']);
        $sent = $this->captureSubscriptions();

        $response = $this->service()->subscribe($this->dto([
            'events' => ['APPROVED_TRANSACTIONS', 'CARD_UPDATE', 'CARD_UPDATE'],
        ]));

        $this->assertSame(['CARD_UPDATE'], $response->subscribed);
        $this->assertSame(['APPROVED_TRANSACTIONS'], $response->already_subscribed);
        $this->assertCount(1, $sent);
    }

    #[Test]
    #[DataProvider('gatewayFailures')]
    public function it_keeps_subscribing_after_one_event_fails(\Throwable $failure)
    {
        $this->registered([]);
        $this->action->shouldReceive('subscribe')->twice()->andReturnUsing(
            fn (PaymentSubscribeWebhookServiceDTO $dto) => $dto->event === 'REJECTED_TRANSACTIONS'
                ? throw $failure
                : $this->subscribeResponse($dto->event)
        );

        $response = $this->service()->subscribe($this->dto(['events' => ['REJECTED_TRANSACTIONS', 'CARD_UPDATE']]));

        $this->assertSame(['CARD_UPDATE'], $response->subscribed);
        $this->assertSame(['REJECTED_TRANSACTIONS' => $failure->getMessage()], $response->failed);
    }

    public static function gatewayFailures(): array
    {
        return [
            'recusa' => [new HttpException(422, 'Payment Failed.')],
            'sem conexão' => [new ConnectionException('timeout')],
        ];
    }

    #[Test]
    public function it_subscribes_even_when_the_listing_fails()
    {
        $this->action->shouldReceive('getListSubscribedEvents')->once()->andThrow(new HttpException(404, 'Payment Failed.'));
        $this->captureSubscriptions();

        $response = $this->service()->subscribe($this->dto(['events' => ['CARD_UPDATE']]));

        $this->assertSame(['CARD_UPDATE'], $response->subscribed);
    }

    #[Test]
    public function it_refuses_an_unknown_event_before_calling_the_gateway()
    {
        $this->action->shouldNotReceive('getListSubscribedEvents', 'subscribe');

        $this->expectException(ValidationException::class);

        $this->service()->subscribe($this->dto(['events' => ['CARD_UPDATE', 'FOO']]));
    }

    // --------------------------------------------------------------
    // demais métodos
    // --------------------------------------------------------------

    #[Test]
    public function it_gets_the_subscription_of_an_event()
    {
        $this->action->shouldReceive('getSubscription')->once()
            ->with(Mockery::on(fn (PaymentGetSubscriptionWebhookServiceDTO $dto) => $dto->event_name === 'CARD_UPDATE'))
            ->andReturn(new PaymentGetSubscriptionWebhookResponseDTO('sub-1', null, 'CARD_UPDATE', null, null));

        $response = $this->service()->getSubscription($this->dto(['event_name' => 'CARD_UPDATE']));

        $this->assertSame('sub-1', $response->subscription['subscription_id']);
    }

    #[Test]
    public function it_unsubscribes_an_event()
    {
        $this->action->shouldReceive('unsubscribe')->once()
            ->with(Mockery::on(fn (PaymentGetSubscriptionWebhookServiceDTO $dto) => $dto->event_name === 'CARD_UPDATE'));

        $response = $this->service()->unsubscribe($this->dto(['event_name' => 'CARD_UPDATE']));

        $this->assertSame(['unsubscribed' => 'CARD_UPDATE'], $response->toArray());
    }

    #[Test]
    public function it_lists_the_messages_with_the_filters()
    {
        $this->action->shouldReceive('getListAllSubscriptions')->once()
            ->with(Mockery::on(fn (PaymentGetSubscriptionWebhookServiceDTO $dto) => $dto->query() === ['status' => 'failure', 'page' => 2]))
            ->andReturn(new PaymentGetListAllSubscriptionsWebhookResponseDTO(null));

        $response = $this->service()->getListAllSubscriptions($this->dto([
            'event_name' => 'CARD_UPDATE', 'status' => 'failure', 'page' => '2',
        ]));

        $this->assertSame([], $response->notifications);
    }

    #[Test]
    #[DataProvider('idempotencyKeys')]
    public function it_resends_with_the_given_key_or_a_new_one(?string $key)
    {
        $sent = null;
        $this->action->shouldReceive('resendNotificationEvent')->once()->andReturnUsing(
            function (PaymentResendSubscriptionServiceDTO $dto) use (&$sent) {
                $sent = $dto;

                return new PaymentResendSubscriptionResponseDTO('e-1', null, null, null, null, 'APPROVED', null, null, null);
            }
        );

        $response = $this->service()->resendNotificationEvent($this->dto([
            'event_name' => 'CARD_UPDATE', 'event_id' => 'e-1', 'payment_id' => 'pay-1', 'status' => 'APPROVED',
            'idempotency_key' => $key,
        ]));

        $key === null
            ? $this->assertTrue(Str::isUuid($sent->idempotency_key))
            : $this->assertSame($key, $sent->idempotency_key);
        $this->assertSame(['e-1', 'pay-1', 'APPROVED'], [$sent->event_id, $sent->payment_id, $sent->status]);
        $this->assertSame('APPROVED', $response->notification['status']);
    }

    public static function idempotencyKeys(): array
    {
        return [['5e558e18-c4dc-41e9-b641-64b836ddd71f'], [null]];
    }

    #[Test]
    public function it_lists_the_subscribed_events()
    {
        $this->registered(['CARD_UPDATE']);

        $response = $this->service()->getListSubscribedEvents($this->dto());

        $this->assertSame([['event' => 'CARD_UPDATE']], $response->subscriptions);
    }

    // --------------------------------------------------------------
    // helpers
    // --------------------------------------------------------------

    private function service(): PaymentWebhookServiceInterface
    {
        return app(PaymentWebhookServiceInterface::class);
    }

    private function dto(array $data = []): PaymentWebhookServiceDTO
    {
        return PaymentWebhookServiceDTO::fromArray($data);
    }

    private function registered(array $events): void
    {
        $this->action->shouldReceive('getListSubscribedEvents')->once()->andReturn(
            new PaymentSubscribedEventsWebhookResponseDTO(array_map(fn ($event) => ['event' => $event], $events))
        );
    }

    /** Guarda os DTOs enviados à action. */
    private function captureSubscriptions(): \Illuminate\Support\Collection
    {
        $sent = collect();
        $this->action->shouldReceive('subscribe')->andReturnUsing(function (PaymentSubscribeWebhookServiceDTO $dto) use ($sent) {
            $sent->push($dto);

            return $this->subscribeResponse($dto->event);
        });

        return $sent;
    }

    private function subscribeResponse(string $event): PaymentSubscribeWebhookResponseDTO
    {
        return new PaymentSubscribeWebhookResponseDTO('sub-1', null, $event, null, null);
    }
}
