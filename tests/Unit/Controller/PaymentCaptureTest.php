<?php

namespace Tests\Unit\Controller;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RoleNames;
use App\Events\ActivityStoreEvent;
use App\Jobs\NfseQueueJob;
use App\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** POST payments/{id}/capture ponta a ponta: banco, rota e validators reais, só a Getnet é simulada. */
class PaymentCaptureTest extends TestCase
{
    private const URL = 'https://api.pre.globalgetnet.com/dpm/payments-gwproxy/v2/payments/capture';

    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.getnet.pre_domain' => 'https://api.pre.globalgetnet.com']);

        $auth = $this->createMock(PaymentAuthActionInterface::class);
        $auth->method('authenticationToken')->willReturn('token-123');
        app()->instance(PaymentAuthActionInterface::class, $auth);

        Http::preventStrayRequests();
        Event::fake([ActivityStoreEvent::class]);
        Queue::fake();
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_captures_enrolls_and_queues_the_invoice(string $role)
    {
        $payment = $this->payment();
        Http::fake([self::URL => Http::response(['status' => 'CAPTURED', 'payment_id' => 'pay-1', 'amount' => 4000])]);

        $this->capture($role, $payment, ['value_paid' => 4000])->assertSuccessful();

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === self::URL
            && array_keys($request->data()) === ['idempotency_key', 'payment_id', 'amount']
            && $request['payment_id'] === 'pay-1'
            && $request['amount'] === 4000
            && $request['idempotency_key'] !== $payment->key_create_authorization);
        $this->assertSame(PaymentStatus::CAPTURED, $payment->fresh()->status);
        $this->assertSame(4000, $payment->fresh()->value_paid);
        $this->assertDatabaseHas('user_has_courses', [
            'user_id' => $payment->user_id,
            'course_id' => $payment->course_id,
            'payment_id' => $payment->id,
        ]);
        Queue::assertPushed(NfseQueueJob::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class);
    }

    public static function allowedRoles(): array
    {
        return [[RoleNames::ADMIN->value], [RoleNames::DEVELOPER->value]];
    }

    #[Test]
    #[DataProvider('forbiddenRoles')]
    public function it_forbids_other_roles_even_on_their_own_payment(string $role)
    {
        $user = $this->authenticatedUser($role);
        $payment = $this->payment(['user_id' => $user->id]);

        $this->actingAs($user)
            ->postJson("/api/payments/{$payment->id}/capture", ['value_paid' => 1], self::HEADERS)
            ->assertStatus(403);

        Http::assertNothingSent();
        $this->assertSame(PaymentStatus::AUTHORIZED, $payment->fresh()->status);
    }

    public static function forbiddenRoles(): array
    {
        return [
            [RoleNames::STUDENT->value],
            [RoleNames::TRAINER->value],
            [RoleNames::DIRECTOR->value],
            [RoleNames::MANAGER->value],
        ];
    }

    #[Test]
    #[DataProvider('refusedStatuses')]
    public function it_keeps_the_payment_when_the_gateway_refuses(string $status)
    {
        $payment = $this->payment();
        Http::fake([self::URL => Http::response(['status' => $status])]);

        $this->capture(RoleNames::ADMIN->value, $payment, ['value_paid' => 4000])->assertStatus(400);

        $this->assertSame(PaymentStatus::AUTHORIZED, $payment->fresh()->status);
        $this->assertSame(5000, $payment->fresh()->value_paid);
        Queue::assertNotPushed(NfseQueueJob::class);
    }

    public static function refusedStatuses(): array
    {
        return [['DENIED'], ['ERROR']];
    }

    #[Test]
    #[DataProvider('notCapturable')]
    public function it_rejects_without_calling_the_gateway(array $override, array $body, int $http)
    {
        $payment = $this->payment($override);

        $this->capture(RoleNames::ADMIN->value, $payment, $body)->assertStatus($http);

        Http::assertNothingSent();
    }

    public static function notCapturable(): array
    {
        return [
            'sem valor' => [[], ['other' => 'x'], 422],
            'valor zero' => [[], ['value_paid' => 0], 422],
            'acima do autorizado' => [[], ['value_paid' => 5001], 400],
            'metodo sem captura' => [['payment_method' => 'CREDIT'], ['value_paid' => 100], 400],
            'ainda pendente' => [['status' => 'PENDING'], ['value_paid' => 100], 400],
            'ja capturado' => [['status' => 'CAPTURED'], ['value_paid' => 100], 400],
            'cancelado' => [['status' => 'CANCELED'], ['value_paid' => 100], 400],
        ];
    }

    private function capture(string $role, Payment $payment, array $body)
    {
        return $this->actingAs($this->authenticatedUser($role))
            ->postJson("/api/payments/{$payment->id}/capture", $body, self::HEADERS);
    }

    private function payment(array $override = []): Payment
    {
        return Payment::factory()->create(array_merge([
            'transaction_id' => 'pay-1',
            'payment_method' => 'CREDIT_PRE_AUTHORIZATION',
            'status' => 'AUTHORIZED',
            'value_paid' => 5000,
            'key_create_authorization' => 'create-key',
        ], $override));
    }
}
