<?php

namespace Tests\Unit\Controller;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Enums\RoleNames;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Endpoints de inscrição de webhooks: rota, request, service e action reais; só a Getnet é simulada. */
class PaymentWebhookTest extends TestCase
{
    private const GETNET = 'https://api.pre.globalgetnet.com/dpm/webhooks/v1/';

    private const URL = '/api/payments-webhooks/subscriptions';

    private const UUID = '6d2e4380-d8a3-4ccb-9138-c289182818a3';

    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.getnet.pre_domain' => 'https://api.pre.globalgetnet.com',
            'services.getnet.seller_id' => 'seller-1',
            'services.getnet.webhook_url' => 'https://loja.com/api/webhooks/getnet',
            'services.getnet.webhook_user' => 'getnet',
            'services.getnet.webhook_password' => 'segredo',
        ]);

        $auth = $this->createMock(PaymentAuthActionInterface::class);
        $auth->method('authenticationToken')->willReturn('token-123');
        app()->instance(PaymentAuthActionInterface::class, $auth);

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_subscribes_using_the_configured_url_even_if_the_client_sends_another()
    {
        Http::fake([
            self::GETNET . 'subscriptions-events' => Http::response(['data' => []]),
            self::GETNET . 'subscriptions' => Http::response(['data' => ['subscription_id' => 's', 'event' => 'CARD_UPDATE']], 201),
        ]);

        $this->asAdmin()->postJson(self::URL, [
            'events' => ['CARD_UPDATE'],
            'url' => 'https://invasor.com',
            'getnet_password' => 'outra',
        ], self::HEADERS)->assertOk()->assertJsonPath('data.subscribed', ['CARD_UPDATE']);

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request['callback_url'] === 'https://loja.com/api/webhooks/getnet'
            && $request['authentication_data']['password'] === 'segredo');
    }

    #[Test]
    public function it_subscribes_the_first_wave_with_an_empty_body()
    {
        Http::fake([
            self::GETNET . 'subscriptions-events' => Http::response(['data' => []]),
            self::GETNET . 'subscriptions' => Http::response(['data' => ['subscription_id' => 's', 'event' => 'APPROVED_TRANSACTIONS']], 201),
        ]);

        $this->asAdmin()->postJson(self::URL, [], self::HEADERS)->assertOk()->assertJsonCount(6, 'data.subscribed');
    }

    #[Test]
    public function it_lists_the_subscribed_events()
    {
        Http::fake([self::GETNET . 'subscriptions-events' => Http::response(['data' => [['subscription_id' => 's', 'event' => 'CARD_UPDATE']]])]);

        $this->asAdmin()->getJson(self::URL, self::HEADERS)->assertOk()->assertJsonPath('data.subscriptions.0.event', 'CARD_UPDATE');
    }

    #[Test]
    public function it_shows_and_removes_a_subscription()
    {
        Http::fake([self::GETNET . 'subscriptions/CARD_UPDATE' => Http::response(['data' => ['subscription_id' => 's', 'event' => 'CARD_UPDATE']])]);
        $this->asAdmin();

        $this->getJson(self::URL . '/CARD_UPDATE', self::HEADERS)->assertOk()->assertJsonPath('data.subscription.subscription_id', 's');
        $this->deleteJson(self::URL . '/CARD_UPDATE', [], self::HEADERS)->assertOk()->assertJsonPath('data.unsubscribed', 'CARD_UPDATE');

        Http::assertSent(fn (Request $request) => $request->method() === 'DELETE');
    }

    #[Test]
    public function it_lists_the_messages_with_the_filters()
    {
        Http::fake([self::GETNET . 'subscriptions/CARD_UPDATE/events*' => Http::response(['data' => [['event_id' => 'e', 'status' => 'failure']]])]);

        $this->asAdmin()->getJson(self::URL . '/CARD_UPDATE/events?status=failure&limit=5', self::HEADERS)
            ->assertOk()
            ->assertJsonPath('data.notifications.0.event_id', 'e');

        Http::assertSent(fn (Request $request) => $request->url() === self::GETNET . 'subscriptions/CARD_UPDATE/events?status=failure&limit=5');
    }

    #[Test]
    public function it_resends_a_message()
    {
        Http::fake([self::GETNET . '*' => Http::response(['data' => ['status' => 'APPROVED']])]);

        $this->asAdmin()->patchJson(self::URL . '/CARD_UPDATE/events/' . self::UUID, [
            'payment_id' => self::UUID,
            'status' => 'APPROVED',
        ], self::HEADERS)->assertOk()->assertJsonPath('data.notification.status', 'APPROVED');

        Http::assertSent(fn (Request $request) => $request->url() === self::GETNET . 'subscriptions/CARD_UPDATE/events/' . self::UUID
            && $request['idempotency_key'] !== null);
    }

    #[Test]
    #[DataProvider('invalidRequests')]
    public function it_returns_422_without_calling_the_gateway(string $method, string $path, array $body)
    {
        $this->asAdmin()->json($method, self::URL . $path, $body, self::HEADERS)->assertStatus(422);

        Http::assertNothingSent();
    }

    public static function invalidRequests(): array
    {
        return [
            'evento na inscrição' => ['POST', '', ['events' => ['FOO']]],
            'evento na consulta' => ['GET', '/FOO', []],
            'evento na remoção' => ['DELETE', '/FOO', []],
            'filtro' => ['GET', '/CARD_UPDATE/events?limit=5000', []],
            'reenvio sem pagamento' => ['PATCH', '/CARD_UPDATE/events/' . self::UUID, ['status' => 'APPROVED']],
            'event_id' => ['PATCH', '/CARD_UPDATE/events/abc', ['status' => 'APPROVED', 'payment_id' => self::UUID]],
        ];
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function it_is_forbidden_for_other_roles(string $method, string $path)
    {
        $this->actingAs($this->authenticatedUser(RoleNames::DIRECTOR->value))
            ->json($method, self::URL . $path, [], self::HEADERS)
            ->assertStatus(403);

        Http::assertNothingSent();
    }

    public static function endpoints(): array
    {
        return [
            ['GET', ''],
            ['POST', ''],
            ['GET', '/CARD_UPDATE'],
            ['DELETE', '/CARD_UPDATE'],
            ['GET', '/CARD_UPDATE/events'],
            ['PATCH', '/CARD_UPDATE/events/' . self::UUID],
        ];
    }

    #[Test]
    public function it_requires_authentication()
    {
        $this->getJson(self::URL, self::HEADERS)->assertStatus(401);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->authenticatedUser(RoleNames::ADMIN->value));
    }
}
