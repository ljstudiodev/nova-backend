<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\Enums\Payment\PaymentStatus;
use App\Jobs\NfseQueueJob;
use App\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PaymentRecordManagementByKeyActionTest extends TestCase
{
    private const KEY = 'fd23d518-e622-4744-bc1f-3870f23610de';
    private const URL = 'https://api.pre.globalgetnet.com/dpm/hub-payment-info/v1/payments/info/pay-1/' . self::KEY;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.getnet.pre_domain' => 'https://api.pre.globalgetnet.com']);

        $auth = $this->createMock(PaymentAuthActionInterface::class);
        $auth->method('authenticationToken')->willReturn('token-123');
        app()->instance(PaymentAuthActionInterface::class, $auth);

        Http::preventStrayRequests();
        Queue::fake();
    }

    #[Test]
    public function it_gets_the_history_with_both_path_params_and_bearer_token()
    {
        $payment = $this->payment();
        Http::fake([self::URL => Http::response($this->body('PENDING'))]);

        $this->action()->getTransactionByIdempotencyKey($payment, self::KEY);

        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer token-123'));
    }

    #[Test]
    public function it_queries_with_the_given_key_and_not_only_the_create_one()
    {
        $payment = $this->payment(['key_create_authorization' => 'create-key', 'key_cancel' => self::KEY]);
        Http::fake([self::URL => Http::response($this->body('CANCELED'))]);

        $this->action()->getTransactionByIdempotencyKey($payment, self::KEY);

        Http::assertSent(fn (Request $request) => $request->url() === self::URL);
    }

    #[Test]
    #[DataProvider('historyStatuses')]
    public function it_returns_the_history_status_without_changing_anything(string $stored, string $history)
    {
        $payment = $this->payment(['status' => $stored]);
        Http::fake([self::URL => Http::response($this->body($history))]);

        $dto = $this->action()->getTransactionByIdempotencyKey($payment, self::KEY);

        $this->assertSame($history, $dto->status);
        $this->assertSame(PaymentStatus::from($stored), $payment->fresh()->status);
        $this->assertDatabaseMissing('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertNothingPushed();
    }

    public static function historyStatuses(): array
    {
        return [
            'pending, history approved' => ['PENDING', 'APPROVED'],
            'canceled, old create key still approved' => ['CANCELED', 'APPROVED'],
            'approved, history denied' => ['APPROVED', 'DENIED'],
        ];
    }

    #[Test]
    #[DataProvider('httpErrors')]
    public function it_aborts_with_the_gateway_status_on_http_error(int $status)
    {
        $payment = $this->payment();
        Http::fake([self::URL => Http::response(['message' => 'x'], $status)]);

        try {
            $this->action()->getTransactionByIdempotencyKey($payment, self::KEY);
            $this->fail('Expected an HttpException.');
        } catch (HttpException $e) {
            $this->assertSame($status, $e->getStatusCode());
        }
    }

    public static function httpErrors(): array
    {
        return [[404], [500]];
    }

    #[Test]
    #[DataProvider('invalidBodies')]
    public function it_rejects_an_invalid_response_and_keeps_the_payment(array $body)
    {
        $payment = $this->payment();
        Http::fake([self::URL => Http::response($body)]);

        try {
            $this->action()->getTransactionByIdempotencyKey($payment, self::KEY);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException) {
            $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);
            Queue::assertNothingPushed();
        }
    }

    public static function invalidBodies(): array
    {
        $response = fn (array $content) => [['type' => 'response', 'content' => $content]];

        return [
            'missing key' => [['items' => $response(['status' => 'APPROVED'])]],
            'unknown key' => [['idempotency_key' => 'nope', 'items' => $response(['status' => 'APPROVED'])]],
            'unknown payment id' => [['idempotency_key' => self::KEY, 'items' => $response(['status' => 'APPROVED', 'payment_id' => 'nope'])]],
            'missing items' => [['idempotency_key' => self::KEY]],
            'no status in items' => [['idempotency_key' => self::KEY, 'items' => [['type' => 'request', 'content' => []]]]],
            'undocumented status' => [['idempotency_key' => self::KEY, 'items' => $response(['status' => 'WAITING'])]],
        ];
    }

    private function action(): PaymentRecordManagementActionInterface
    {
        return app(PaymentRecordManagementActionInterface::class);
    }

    private function payment(array $override = []): Payment
    {
        return Payment::factory()->card()->pending()->create(array_merge([
            'transaction_id' => 'pay-1',
            'key_create_authorization' => self::KEY,
        ], $override));
    }

    private function body(string $status): array
    {
        return [
            'rel' => 'CREDIT',
            'idempotency_key' => self::KEY,
            'registered_at' => '2026-10-28T13:18:31.690Z',
            'items' => [
                ['type' => 'request', 'content' => ['amount' => 9005]],
                ['type' => 'response', 'content' => ['payment_id' => 'pay-1', 'status' => $status]],
            ],
        ];
    }
}
