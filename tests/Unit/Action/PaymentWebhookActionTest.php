<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Actions\Contracts\PaymentWebhookActionInterface;
use App\DTO\Service\Payment\PaymentGetSubscriptionWebhookServiceDTO;
use App\DTO\Service\Payment\PaymentResendSubscriptionServiceDTO;
use App\DTO\Service\Payment\PaymentSubscribeWebhookServiceDTO;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Gerenciamento de webhooks: DTOs, validators e montagem das requests reais; só a Getnet é simulada. */
class PaymentWebhookActionTest extends TestCase
{
    private const BASE = 'https://api.pre.globalgetnet.com/dpm/webhooks/v1/';

    private const EVENT_ID = '6d2e4380-d8a3-4ccb-9138-c289182818a3';

    private const PAYMENT_ID = 'b75a4182-b3ff-4c13-a08d-b6a5107f9cfb';

    private const KEY = '5e558e18-c4dc-41e9-b641-64b836ddd71f';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.getnet.pre_domain' => 'https://api.pre.globalgetnet.com',
            'services.getnet.seller_id' => 'seller-1',
        ]);

        $auth = $this->createMock(PaymentAuthActionInterface::class);
        $auth->method('authenticationToken')->willReturn('token-123');
        app()->instance(PaymentAuthActionInterface::class, $auth);

        Http::preventStrayRequests();
    }

    // --------------------------------------------------------------
    // subscribe
    // --------------------------------------------------------------

    #[Test]
    public function it_subscribes_with_basic_credentials_and_the_seller_header()
    {
        $this->fakeData($this->subscription(), 201);

        $response = $this->action()->subscribe($this->subscribeDto());

        $this->assertSame('sub-1', $response->subscription_id);
        $this->assertSame('APPROVED_TRANSACTIONS', $response->event);
        $this->assertSent('POST', 'subscriptions', fn (Request $request) => $request->data() === [
            'callback_url' => 'https://loja.com/api/webhooks/getnet',
            'event' => 'APPROVED_TRANSACTIONS',
            'authentication_type' => 'user_credentials',
            'authentication_data' => ['user' => 'getnet', 'password' => 'segredo'],
        ]);
    }

    #[Test]
    public function it_sends_only_the_oauth_fields_that_were_filled()
    {
        $this->fakeData($this->subscription(), 201);

        $this->action()->subscribe($this->subscribeDto([
            'authentication_type' => 'oauth',
            'oauth_url' => 'https://loja.com/oauth/token',
            'client_id' => 'id-1',
            'client_secret' => 'secret-1',
        ]));

        $this->assertSent('POST', 'subscriptions', fn (Request $request) => $request['authentication_data'] === [
            'oauth_url' => 'https://loja.com/oauth/token',
            'client_id' => 'id-1',
            'client_secret' => 'secret-1',
        ]);
    }

    #[Test]
    #[DataProvider('invalidSubscriptions')]
    public function it_does_not_call_the_gateway_with_an_invalid_subscription(array $override, string $error)
    {
        $this->assertInvalid($error, fn () => $this->action()->subscribe($this->subscribeDto($override)));
    }

    public static function invalidSubscriptions(): array
    {
        return [
            'sem URL' => [['callback_url' => null], 'callback_url'],
            'URL sem https' => [['callback_url' => 'http://loja.com'], 'callback_url'],
            'evento desconhecido' => [['event' => 'FOO'], 'event'],
            'tipo desconhecido' => [['authentication_type' => 'basic'], 'authentication_type'],
            'sem senha' => [['password' => null], 'authentication_data.password'],
            'oauth incompleto' => [['authentication_type' => 'oauth'], 'authentication_data.client_secret'],
        ];
    }

    // --------------------------------------------------------------
    // consulta e remoção de uma inscrição
    // --------------------------------------------------------------

    #[Test]
    public function it_gets_a_subscription_by_the_event_in_the_path()
    {
        $this->fakeData($this->subscription());

        $response = $this->action()->getSubscription($this->getDto());

        $this->assertSame('sub-1', $response->subscription_id);
        $this->assertSent('GET', 'subscriptions/APPROVED_TRANSACTIONS');
    }

    #[Test]
    public function it_unsubscribes_with_a_delete()
    {
        $this->fakeData('');

        $this->action()->unsubscribe($this->getDto());

        $this->assertSent('DELETE', 'subscriptions/APPROVED_TRANSACTIONS');
    }

    #[Test]
    #[DataProvider('methodsByEvent')]
    public function it_requires_a_known_event(string $method)
    {
        $this->assertInvalid('event_name', fn () => $this->action()->{$method}($this->getDto(['event_name' => 'FOO'])));
    }

    public static function methodsByEvent(): array
    {
        return [['getSubscription'], ['unsubscribe'], ['getListAllSubscriptions']];
    }

    // --------------------------------------------------------------
    // mensagens de um evento
    // --------------------------------------------------------------

    #[Test]
    public function it_lists_the_messages_sending_the_filters_in_the_query()
    {
        $this->fakeData([[
            'event_id' => self::EVENT_ID,
            'payment_id' => self::PAYMENT_ID,
            'status' => 'failure',
            'data' => ['status' => 'APPROVED'],
        ]]);

        $response = $this->action()->getListAllSubscriptions($this->getDto([
            'status' => 'failure',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-09',
            'limit' => '20',
        ]));

        $this->assertSame(self::EVENT_ID, $response->notifications[0]['event_id']);
        $this->assertSame(['status' => 'APPROVED'], $response->notifications[0]['data']);
        $this->assertSent('GET', 'subscriptions/APPROVED_TRANSACTIONS/events?status=failure&start_date=2026-12-01&end_date=2026-12-09&limit=20');
    }

    #[Test]
    #[DataProvider('invalidFilters')]
    public function it_validates_the_filters_before_listing(array $filters, string $error)
    {
        $this->assertInvalid($error, fn () => $this->action()->getListAllSubscriptions($this->getDto($filters)));
    }

    public static function invalidFilters(): array
    {
        return [
            'limite acima de 1000' => [['limit' => 1001], 'limit'],
            'status' => [['status' => 'APPROVED'], 'status'],
            'data fora do formato' => [['start_date' => '01/12/2026'], 'start_date'],
            'fim antes do início' => [['start_date' => '2026-12-09', 'end_date' => '2026-12-01'], 'end_date'],
            'payment_id' => [['payment_id' => '10'], 'payment_id'],
        ];
    }

    // --------------------------------------------------------------
    // reenvio
    // --------------------------------------------------------------

    #[Test]
    public function it_resends_a_message_with_the_ids_in_the_path_and_three_fields_in_the_body()
    {
        $this->fakeData(['event_id' => self::EVENT_ID, 'status' => 'APPROVED', 'message' => ['payment_id' => self::PAYMENT_ID]]);

        $response = $this->action()->resendNotificationEvent($this->resendDto());

        $this->assertSame('APPROVED', $response->status);
        $this->assertSame(['payment_id' => self::PAYMENT_ID], $response->message);
        $this->assertSent('PATCH', 'subscriptions/APPROVED_TRANSACTIONS/events/' . self::EVENT_ID, fn (Request $request) => $request->data() === [
            'idempotency_key' => self::KEY,
            'payment_id' => self::PAYMENT_ID,
            'status' => 'APPROVED',
        ]);
    }

    #[Test]
    #[DataProvider('resendRequiredFields')]
    public function it_requires_every_field_to_resend(string $field)
    {
        $this->assertInvalid($field, fn () => $this->action()->resendNotificationEvent($this->resendDto([$field => null])));
    }

    public static function resendRequiredFields(): array
    {
        return [['event_name'], ['event_id'], ['idempotency_key'], ['payment_id'], ['status']];
    }

    // --------------------------------------------------------------
    // eventos inscritos e erros do gateway
    // --------------------------------------------------------------

    #[Test]
    public function it_lists_the_subscribed_events()
    {
        $this->fakeData([$this->subscription(), $this->subscription(['event' => 'CARD_UPDATE'])]);

        $response = $this->action()->getListSubscribedEvents();

        $this->assertSame(['APPROVED_TRANSACTIONS', 'CARD_UPDATE'], array_column($response->subscriptions, 'event'));
        $this->assertSent('GET', 'subscriptions-events');
    }

    #[Test]
    public function it_rejects_a_response_without_the_subscription_id()
    {
        $this->fakeData(['event' => 'APPROVED_TRANSACTIONS']);

        $this->expectException(ValidationException::class);

        $this->action()->getSubscription($this->getDto());
    }

    #[Test]
    public function it_repeats_the_gateway_error_status()
    {
        Http::fake(['*' => Http::response(['code' => 'subscription_already_registered'], 422)]);

        try {
            $this->action()->subscribe($this->subscribeDto());
            $this->fail('Expected an HttpException.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }
    }

    // --------------------------------------------------------------
    // helpers
    // --------------------------------------------------------------

    private function action(): PaymentWebhookActionInterface
    {
        return app(PaymentWebhookActionInterface::class);
    }

    private function subscribeDto(array $override = []): PaymentSubscribeWebhookServiceDTO
    {
        return PaymentSubscribeWebhookServiceDTO::fromArray(array_merge([
            'callback_url' => 'https://loja.com/api/webhooks/getnet',
            'event' => 'APPROVED_TRANSACTIONS',
            'authentication_type' => 'user_credentials',
            'user' => 'getnet',
            'password' => 'segredo',
        ], $override));
    }

    private function getDto(array $override = []): PaymentGetSubscriptionWebhookServiceDTO
    {
        return PaymentGetSubscriptionWebhookServiceDTO::fromArray(array_merge([
            'event_name' => 'APPROVED_TRANSACTIONS',
        ], $override));
    }

    private function resendDto(array $override = []): PaymentResendSubscriptionServiceDTO
    {
        return PaymentResendSubscriptionServiceDTO::fromArray(array_merge([
            'event_name' => 'APPROVED_TRANSACTIONS',
            'event_id' => self::EVENT_ID,
            'idempotency_key' => self::KEY,
            'payment_id' => self::PAYMENT_ID,
            'status' => 'APPROVED',
        ], $override));
    }

    private function subscription(array $override = []): array
    {
        return array_merge([
            'subscription_id' => 'sub-1',
            'event' => 'APPROVED_TRANSACTIONS',
            'callback_url' => 'https://loja.com/api/webhooks/getnet',
            'authentication_type' => 'user_credentials',
        ], $override);
    }

    private function fakeData(array|string $data, int $status = 200): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => $data], $status)]);
    }

    private function assertSent(string $method, string $path, ?callable $check = null): void
    {
        Http::assertSent(fn (Request $request) => $request->method() === $method
            && $request->url() === self::BASE . $path
            && $request->header('x-seller-id') === ['seller-1']
            && ($check === null || $check($request)));
    }

    private function assertInvalid(string $field, callable $call): void
    {
        try {
            $call();
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }

        Http::assertNothingSent();
    }
}
