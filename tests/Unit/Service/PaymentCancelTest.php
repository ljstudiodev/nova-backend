<?php

namespace Tests\Unit\Service;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Enums\NfseStatus;
use App\Enums\Payment\PaymentStatus;
use App\Events\SubscriptionUserEnrollmentEvent;
use App\Jobs\NfseCancelJob;
use App\Jobs\NfseQueueJob;
use App\Models\Nfse;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Contracts\Nfse\NfseServiceInterface;
use App\Services\Contracts\Payment\PaymentCancellationServiceInterface;
use App\DTO\Service\Nfse\NfseServiceDTO;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Cancelamento ponta a ponta: banco e validators reais, só a Getnet é simulada. */
class PaymentCancelTest extends TestCase
{
    private const URL = 'https://api.pre.globalgetnet.com/dpm/payments-gwproxy/v2/payments/cancel';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.getnet.pre_domain' => 'https://api.pre.globalgetnet.com']);

        $auth = $this->createMock(PaymentAuthActionInterface::class);
        $auth->method('authenticationToken')->willReturn('token-123');
        app()->instance(PaymentAuthActionInterface::class, $auth);

        Http::preventStrayRequests();
        Queue::fake();
        Event::fake([SubscriptionUserEnrollmentEvent::class]);
    }

    #[Test]
    public function it_sends_a_total_cancel_with_a_key_stored_before_the_call()
    {
        $payment = $this->payment();
        $storedDuringCall = null;
        Http::fake([self::URL => function () use ($payment, &$storedDuringCall) {
            $storedDuringCall = $payment->fresh()->key_cancel;

            return Http::response(['status' => 'CANCELED', 'payment_id' => 'pay-1']);
        }]);

        $this->service()->cancel($payment->id);

        $this->assertNotNull($storedDuringCall);
        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request->data() === [
                'idempotency_key' => $storedDuringCall,
                'payment_id' => 'pay-1',
                'payment_method' => 'CREDIT',
            ]);
        $this->assertSame($storedDuringCall, $payment->fresh()->key_cancel);
    }

    #[Test]
    #[DataProvider('acceptedStatuses')]
    public function it_stores_the_status_and_revokes_enrollment_and_invoice(string $status)
    {
        $payment = $this->payment();
        $this->enroll($payment);
        Nfse::factory()->create(['payment_id' => $payment->id, 'status' => NfseStatus::ISSUED->value]);
        Http::fake([self::URL => Http::response(['status' => $status])]);

        $this->service()->cancel($payment->id);

        $this->assertSame(PaymentStatus::from($status), $payment->fresh()->status);
        $this->assertSoftDeleted('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(NfseCancelJob::class, 1);
        Event::assertDispatched(SubscriptionUserEnrollmentEvent::class);
    }

    public static function acceptedStatuses(): array
    {
        return [['CANCELED'], ['REFUNDED']];
    }

    #[Test]
    public function it_ignores_invoices_already_canceled_or_failed()
    {
        $payment = $this->payment();
        Nfse::factory()->create(['payment_id' => $payment->id, 'status' => NfseStatus::CANCELED->value]);
        Nfse::factory()->create(['payment_id' => $payment->id, 'status' => NfseStatus::ERROR->value]);
        Http::fake([self::URL => Http::response(['status' => 'CANCELED'])]);

        $this->service()->cancel($payment->id);

        Queue::assertNotPushed(NfseCancelJob::class);
        Event::assertNotDispatched(SubscriptionUserEnrollmentEvent::class);
    }

    #[Test]
    #[DataProvider('refusedStatuses')]
    public function it_keeps_everything_and_discards_the_key_when_refused(string $status)
    {
        $payment = $this->payment();
        $this->enroll($payment);
        Http::fake([self::URL => Http::response(['status' => $status])]);

        try {
            $this->service()->cancel($payment->id);
            $this->fail('Expected a BadRequestHttpException.');
        } catch (BadRequestHttpException) {
            $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
            $this->assertNull($payment->fresh()->key_cancel);
            $this->assertNotSoftDeleted('user_has_courses', ['payment_id' => $payment->id]);
            Queue::assertNothingPushed();
        }
    }

    public static function refusedStatuses(): array
    {
        return [['DENIED'], ['ERROR']];
    }

    #[Test]
    public function it_reuses_the_key_after_a_failure_without_a_definitive_answer()
    {
        $payment = $this->payment();
        Http::fake([self::URL => Http::sequence()
            ->push(['message' => 'x'], 500)
            ->push(['status' => 'CANCELED'])]);

        try {
            $this->service()->cancel($payment->id);
            $this->fail('Expected an HttpException.');
        } catch (HttpException) {
            $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
        }
        $firstKey = $payment->fresh()->key_cancel;

        $this->service()->cancel($payment->id);

        $this->assertNotNull($firstKey);
        $keys = Http::recorded()->map(fn (array $pair) => $pair[0]['idempotency_key'])->all();
        $this->assertSame([$firstKey, $firstKey], $keys);
    }

    #[Test]
    #[DataProvider('finalStatuses')]
    public function it_refuses_a_payment_that_is_already_final(string $status)
    {
        $payment = $this->payment(['status' => $status]);

        try {
            $this->service()->cancel($payment->id);
            $this->fail('Expected a BadRequestHttpException.');
        } catch (BadRequestHttpException) {
            Http::assertNothingSent();
        }
    }

    public static function finalStatuses(): array
    {
        return [['CANCELED'], ['REFUNDED'], ['DENIED']];
    }

    #[Test]
    public function it_cancels_only_locally_when_there_is_no_transaction()
    {
        $payment = $this->payment(['transaction_id' => null, 'status' => 'PENDING']);

        $this->service()->cancel($payment->id);

        $this->assertSame(PaymentStatus::CANCELED, $payment->fresh()->status);
        Http::assertNothingSent();
    }

    #[Test]
    #[DataProvider('cancelMethods')]
    public function it_sends_the_payment_method_the_cancel_endpoint_expects(string $stored, string $sent)
    {
        $payment = $this->payment(['payment_method' => $stored]);
        Http::fake([self::URL => Http::response(['status' => 'CANCELED'])]);

        $this->service()->cancel($payment->id);

        Http::assertSent(fn (Request $request) => $request['payment_method'] === $sent);
    }

    public static function cancelMethods(): array
    {
        return [
            ['DEBIT', 'DEBIT'],
            ['CREDIT_AUTHORIZATION', 'CREDIT_AUTHORIZATION'],
            ['INSTANT_TRANSFER', 'PIX'],
            ['INSTANT_TRANSFER_PREAUTH', 'PIX'],
        ];
    }

    #[Test]
    public function it_cancels_an_unpaid_pix_only_locally_and_does_not_reopen_it()
    {
        $payment = $this->payment(['payment_method' => 'INSTANT_TRANSFER', 'status' => 'PENDING']);
        Http::fake(['*/payments/info/pay-1' => Http::response(['payment_id' => 'pay-1', 'status' => 'PENDING'])]);

        $this->service()->cancel($payment->id);
        Http::assertNothingSent();
        app(\App\Actions\Contracts\PaymentRecordManagementActionInterface::class)->getTransaction($payment->fresh());

        $this->assertSame(PaymentStatus::CANCELED, $payment->fresh()->status);
    }

    #[Test]
    public function it_does_not_issue_a_queued_invoice_of_a_canceled_payment()
    {
        $payment = $this->payment(['status' => 'CANCELED']);
        $nfse = Mockery::mock(NfseServiceInterface::class);
        $nfse->shouldNotReceive('queue');

        (new NfseQueueJob(NfseServiceDTO::fromArray(['payment_id' => $payment->id])))
            ->handle($nfse, app(PaymentRepositoryInterface::class));
    }

    #[Test]
    public function it_issues_the_queued_invoice_of_a_paid_payment()
    {
        $payment = $this->payment();
        $nfse = Mockery::mock(NfseServiceInterface::class);
        $nfse->shouldReceive('queue')->once();

        (new NfseQueueJob(NfseServiceDTO::fromArray(['payment_id' => $payment->id])))
            ->handle($nfse, app(PaymentRepositoryInterface::class));
    }

    private function service(): PaymentCancellationServiceInterface
    {
        return app(PaymentCancellationServiceInterface::class);
    }

    private function payment(array $override = []): Payment
    {
        return Payment::factory()->create(array_merge([
            'payment_method' => 'CREDIT',
            'status' => 'APPROVED',
            'transaction_id' => 'pay-1',
            'key_cancel' => null,
        ], $override));
    }

    private function enroll(Payment $payment): void
    {
        DB::table('user_has_courses')->insert([
            'user_id' => $payment->user_id,
            'course_id' => $payment->course_id,
            'payment_id' => $payment->id,
        ]);
    }
}
