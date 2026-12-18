<?php

namespace Tests\Unit\Service;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\DTO\Service\PaymentServiceDTO;
use App\Enums\Payment\PaymentStatus;
use App\Jobs\NfseQueueJob;
use App\Jobs\PaymentCheckStatusJob;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use App\Services\Contracts\Payment\PaymentOfflineServiceInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** PIX ponta a ponta a partir do service: banco e validators reais, só a Getnet é simulada. */
class PaymentPixTest extends TestCase
{
    private const URL = 'https://api.pre.globalgetnet.com/dpm/payments-gwproxy/v2/payments/qrcode/pix';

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
    public function it_generates_the_qr_code_and_waits_for_the_payment()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Http::fake([self::URL => Http::response($this->pixResponse(), 201)]);

        $result = $this->pix($user, $course);

        $payment = Payment::where('course_id', $course->id)->sole();
        $this->assertSame('pix-1', $payment->transaction_id);
        $this->assertSame(PaymentStatus::PENDING, $payment->status);
        $this->assertNotNull($payment->key_create_authorization);
        $this->assertSame('000201pix', $result->pix_copy_paste);
        $this->assertSame('2030-01-01 10:00:00', $result->due_date->format('Y-m-d H:i:s'));
        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request->data() === [
                'amount' => 8900,
                'currency' => 'BRL',
                'customer_id' => (string) $user->id,
                'order_id' => $payment->order_id,
                'idempotency_key' => $payment->key_create_authorization,
            ]);
        $this->assertDatabaseMissing('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(PaymentCheckStatusJob::class);
        Queue::assertNotPushed(NfseQueueJob::class);
    }

    #[Test]
    public function it_enrolls_when_the_pix_is_already_approved()
    {
        $course = Course::factory()->create();
        Http::fake([self::URL => Http::response($this->pixResponse('APPROVED'), 201)]);

        $this->pix(User::factory()->create(), $course);

        $payment = Payment::where('course_id', $course->id)->sole();
        $this->assertSame(PaymentStatus::APPROVED, $payment->status);
        $this->assertDatabaseHas('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(NfseQueueJob::class, 1);
    }

    #[Test]
    public function it_enrolls_when_the_query_reports_the_pix_as_approved()
    {
        $course = Course::factory()->create();
        Http::fake([
            self::URL => Http::response($this->pixResponse(), 201),
            self::INFO_URL . 'pix-1' => Http::response(['payment_id' => 'pix-1', 'status' => 'APPROVED']),
        ]);
        $this->pix(User::factory()->create(), $course);
        $payment = Payment::where('course_id', $course->id)->sole();

        app(PaymentRecordManagementActionInterface::class)->getTransaction($payment);

        $this->assertDatabaseHas('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(NfseQueueJob::class, 1);
    }

    #[Test]
    public function it_cancels_the_previous_unpaid_pix_without_calling_the_gateway()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Http::fake([self::URL => Http::sequence()
            ->push($this->pixResponse(), 201)
            ->push(['payment_id' => 'pix-2'] + $this->pixResponse(), 201)]);

        $this->pix($user, $course);
        $this->pix($user, $course);

        $this->assertSame(PaymentStatus::CANCELED, Payment::where('transaction_id', 'pix-1')->sole()->status);
        $this->assertSame(PaymentStatus::PENDING, Payment::where('transaction_id', 'pix-2')->sole()->status);
        Http::assertSentCount(2);
    }

    #[Test]
    #[DataProvider('refusedStatuses')]
    public function it_marks_the_payment_when_the_gateway_refuses(string $status)
    {
        $course = Course::factory()->create();
        Http::fake([self::URL => Http::response(['payment_id' => 'pix-1', 'status' => $status], 201)]);

        try {
            $this->pix(User::factory()->create(), $course);
            $this->fail('Expected the PIX to be refused');
        } catch (BadRequestHttpException) {
            $this->assertSame($status, Payment::where('course_id', $course->id)->sole()->status->value);
        }

        Queue::assertNotPushed(PaymentCheckStatusJob::class);
    }

    public static function refusedStatuses(): array
    {
        return [['DENIED'], ['ERROR']];
    }

    #[Test]
    public function it_rejects_a_pending_response_without_the_qr_code()
    {
        Http::fake([self::URL => Http::response(['payment_id' => 'pix-1', 'status' => 'PENDING'], 201)]);

        $this->expectException(ValidationException::class);

        $this->pix(User::factory()->create(), Course::factory()->create());
    }

    #[Test]
    public function it_keeps_the_payment_pending_when_the_gateway_fails()
    {
        $course = Course::factory()->create();
        Http::fake([self::URL => Http::response([], 500)]);

        try {
            $this->pix(User::factory()->create(), $course);
            $this->fail('Expected the gateway failure');
        } catch (HttpException $e) {
            $this->assertSame(500, $e->getStatusCode());
        }

        $payment = Payment::where('course_id', $course->id)->sole();
        $this->assertSame(PaymentStatus::PENDING, $payment->status);
        $this->assertNull($payment->transaction_id);
    }

    private function pix(User $user, Course $course)
    {
        return app(PaymentOfflineServiceInterface::class)->pix(PaymentServiceDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_method' => 'INSTANT_TRANSFER',
            'value_paid' => 8900,
        ]));
    }

    private function pixResponse(string $status = 'PENDING'): array
    {
        return [
            'payment_id' => 'pix-1',
            'status' => $status,
            'additional_data' => ['qr_code' => '000201pix', 'expiration_date_qrcode' => '2030-01-01T10:00:00'],
        ];
    }
}
