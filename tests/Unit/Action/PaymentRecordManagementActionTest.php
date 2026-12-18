<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use App\Enums\Payment\PaymentStatus;
use App\Jobs\NfseQueueJob;
use App\Models\Payment;
use App\Models\UserCoursePivot;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PaymentRecordManagementActionTest extends TestCase
{
    private const INFO_URL = 'https://api.pre.globalgetnet.com/dpm/hub-payment-info/v1/payments/info/';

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
    public function it_gets_the_transaction_with_the_payment_id_in_the_path_and_bearer_token()
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('AUTHORIZED'))]);

        $this->action()->getTransaction($payment);

        Http::assertSent(fn (Request $request) => $request->url() === self::INFO_URL . 'pay-1'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer token-123'));
    }

    #[Test]
    public function it_url_encodes_the_payment_id()
    {
        $payment = $this->payment(['transaction_id' => 'a/b c']);
        Http::fake(['*' => Http::response($this->body('AUTHORIZED', 'a/b c'))]);

        $this->action()->getTransaction($payment);

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/info/a%2Fb%20c'));
    }

    #[Test]
    public function it_returns_the_response_dto()
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('AUTHORIZED'))]);

        $dto = $this->action()->getTransaction($payment);

        $this->assertInstanceOf(PaymentGetTransactionResponseDTO::class, $dto);
        $this->assertSame('pay-1', $dto->payment_id);
        $this->assertSame('AUTHORIZED', $dto->status);
        $this->assertSame('VISA', $dto->card_brand);
        $this->assertSame(2, $dto->number_installments);
    }

    #[Test]
    public function it_approves_the_payment_enrolls_the_user_and_queues_the_invoice()
    {
        $payment = $this->payment(['value_paid' => 4500]);
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('APPROVED'))]);

        $this->action()->getTransaction($payment);

        $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
        $this->assertDatabaseHas('user_has_courses', [
            'user_id' => $payment->user_id,
            'course_id' => $payment->course_id,
            'payment_id' => $payment->id,
        ]);
        Queue::assertPushed(NfseQueueJob::class, 1);
    }

    #[Test]
    public function it_restores_a_soft_deleted_enrollment_when_approved()
    {
        $payment = $this->payment();
        // insert direto: o delete() de um Pivot sem id apaga a linha de vez em vez de fazer soft delete
        DB::table('user_has_courses')->insert([
            'user_id' => $payment->user_id,
            'course_id' => $payment->course_id,
            'deleted_at' => now(),
        ]);
        $this->assertSoftDeleted('user_has_courses', [
            'user_id' => $payment->user_id,
            'course_id' => $payment->course_id,
        ]);
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('APPROVED'))]);

        $this->action()->getTransaction($payment);

        $restored = UserCoursePivot::withTrashed()
            ->where('user_id', $payment->user_id)
            ->where('course_id', $payment->course_id)
            ->first();

        $this->assertNotNull($restored);
        $this->assertFalse($restored->trashed());
        $this->assertSame($payment->id, $restored->payment_id);
    }

    #[Test]
    public function it_does_nothing_when_the_status_has_not_changed()
    {
        $payment = $this->payment(['status' => PaymentStatus::APPROVED->value]);
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('APPROVED'))]);

        $this->action()->getTransaction($payment);

        $this->assertDatabaseMissing('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_stores_authorized_without_enrolling()
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('AUTHORIZED'))]);

        $this->action()->getTransaction($payment);

        $this->assertSame(PaymentStatus::AUTHORIZED, $payment->fresh()->status);
        $this->assertDatabaseMissing('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_enrolls_and_queues_the_invoice_when_captured()
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('CAPTURED'))]);

        $this->action()->getTransaction($payment);

        $this->assertSame(PaymentStatus::CAPTURED, $payment->fresh()->status);
        $this->assertDatabaseHas('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(NfseQueueJob::class, 1);
    }

    #[Test]
    public function it_does_not_invoice_again_when_approved_becomes_captured()
    {
        $payment = $this->payment(['status' => PaymentStatus::APPROVED->value]);
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('CAPTURED'))]);

        $this->action()->getTransaction($payment);

        $this->assertSame(PaymentStatus::CAPTURED, $payment->fresh()->status);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_rejects_an_undocumented_status_and_keeps_the_payment()
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('SOMETHING_NEW'))]);

        try {
            $this->action()->getTransaction($payment);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException) {
            $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);
        }
    }

    #[Test]
    #[DataProvider('revokedStatuses')]
    public function it_revokes_the_enrollment_when_the_money_was_returned(string $apiStatus)
    {
        \Illuminate\Support\Facades\Event::fake([\App\Events\SubscriptionUserEnrollmentEvent::class]);
        $payment = $this->payment(['status' => PaymentStatus::APPROVED->value]);
        DB::table('user_has_courses')->insert([
            'user_id' => $payment->user_id,
            'course_id' => $payment->course_id,
            'payment_id' => $payment->id,
        ]);
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body($apiStatus))]);

        $this->action()->getTransaction($payment);

        $this->assertSoftDeleted('user_has_courses', ['payment_id' => $payment->id]);
    }

    public static function revokedStatuses(): array
    {
        return [['CANCELED'], ['REFUNDED']];
    }

    #[Test]
    #[DataProvider('failureStatuses')]
    public function it_stores_a_negative_status_without_enrolling(string $apiStatus)
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body($apiStatus))]);

        $this->action()->getTransaction($payment);

        $this->assertSame(PaymentStatus::from($apiStatus), $payment->fresh()->status);
        $this->assertDatabaseMissing('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertNothingPushed();
    }

    public static function failureStatuses(): array
    {
        return [['DENIED'], ['ERROR'], ['CANCELED'], ['REFUNDED']];
    }

    #[Test]
    #[DataProvider('httpErrors')]
    public function it_aborts_with_the_gateway_status_on_http_error(int $status)
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response(['error' => 'x'], $status)]);

        try {
            $this->action()->getTransaction($payment);
            $this->fail('Expected an HttpException.');
        } catch (HttpException $e) {
            $this->assertSame($status, $e->getStatusCode());
            $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);
        }
    }

    public static function httpErrors(): array
    {
        return [[404], [500]];
    }

    #[Test]
    public function it_aborts_with_502_when_the_response_has_no_json_body()
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response('', 200)]);

        try {
            $this->action()->getTransaction($payment);
            $this->fail('Expected an HttpException.');
        } catch (HttpException $e) {
            $this->assertSame(502, $e->getStatusCode());
        }
    }

    #[Test]
    public function it_fails_when_the_response_has_no_status_and_keeps_the_payment()
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response(['payment_id' => 'pay-1'])]);

        try {
            $this->action()->getTransaction($payment);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException) {
            $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);
            Queue::assertNothingPushed();
        }
    }

    #[Test]
    public function it_fails_when_the_response_payment_id_is_unknown()
    {
        $payment = $this->payment();
        Http::fake([self::INFO_URL . 'pay-1' => Http::response($this->body('APPROVED', 'other-id'))]);

        $this->expectException(ValidationException::class);
        $this->action()->getTransaction($payment);
    }

    private function action(): PaymentRecordManagementActionInterface
    {
        return app(PaymentRecordManagementActionInterface::class);
    }

    private function payment(array $override = []): Payment
    {
        return Payment::factory()->card()->pending()->create(array_merge([
            'transaction_id' => 'pay-1',
        ], $override));
    }

    private function body(string $status, string $paymentId = 'pay-1'): array
    {
        return [
            'payment_id' => $paymentId,
            'order_id' => 'IE-testing-1',
            'status' => $status,
            'payment' => [
                'payment_method' => 'CREDIT',
                'number_installments' => 2,
                'card' => ['brand' => 'VISA'],
            ],
        ];
    }
}
