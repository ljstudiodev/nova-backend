<?php

namespace Tests\Unit\Controller;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RoleNames;
use App\Events\ActivityStoreEvent;
use App\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** PATCH payments/{id} ponta a ponta: banco, rota e validators reais, só a Getnet é simulada. */
class PaymentAdjustmentTest extends TestCase
{
    private const URL = 'https://api.pre.globalgetnet.com/dpm/payments-gwproxy/v2/payments';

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
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_adjusts_the_pre_authorization(string $role)
    {
        $payment = $this->payment();
        Http::fake([self::URL => Http::response(['status' => 'AUTHORIZED', 'payment_id' => 'pay-1'])]);

        $this->adjust($role, $payment, ['value_paid' => 7500])->assertSuccessful();

        Http::assertSent(fn (Request $request) => $request->method() === 'PATCH'
            && $request['data'] === [
                'amount' => 7500,
                'payment' => ['payment_id' => 'pay-1', 'payment_method' => 'CREDIT_PRE_AUTHORIZATION'],
            ]
            && $request['idempotency_key'] !== $payment->key_create_authorization);
        $this->assertSame(7500, $payment->fresh()->value_paid);
        $this->assertSame(PaymentStatus::AUTHORIZED, $payment->fresh()->status);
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
            ->patchJson("/api/payments/{$payment->id}", ['value_paid' => 1], self::HEADERS)
            ->assertStatus(403);

        Http::assertNothingSent();
        $this->assertSame(5000, $payment->fresh()->value_paid);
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

        $this->adjust(RoleNames::ADMIN->value, $payment, ['value_paid' => 7500])->assertStatus(400);

        $this->assertSame(5000, $payment->fresh()->value_paid);
        $this->assertSame(PaymentStatus::AUTHORIZED, $payment->fresh()->status);
    }

    public static function refusedStatuses(): array
    {
        return [['DENIED'], ['ERROR']];
    }

    #[Test]
    #[DataProvider('invalidValues')]
    public function it_rejects_an_invalid_value(array $body)
    {
        $payment = $this->payment();

        $this->adjust(RoleNames::ADMIN->value, $payment, $body + ['other' => 'x'])->assertStatus(422);

        Http::assertNothingSent();
    }

    public static function invalidValues(): array
    {
        return [[[]], [['value_paid' => 0]], [['value_paid' => 'abc']]];
    }

    #[Test]
    public function it_rejects_a_payment_that_is_not_a_pre_authorization()
    {
        $payment = $this->payment(['payment_method' => 'CREDIT']);

        $this->adjust(RoleNames::ADMIN->value, $payment, ['value_paid' => 7500])->assertStatus(422);

        Http::assertNothingSent();
    }

    private function adjust(string $role, Payment $payment, array $body)
    {
        return $this->actingAs($this->authenticatedUser($role))
            ->patchJson("/api/payments/{$payment->id}", $body, self::HEADERS);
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
