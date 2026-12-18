<?php

namespace Tests\Unit\Controller;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RoleNames;
use App\Events\ActivityStoreEvent;
use App\Jobs\NfseQueueJob;
use App\Jobs\PaymentCheckStatusJob;
use App\Models\Course;
use App\Models\Payment;
use App\Services\Contracts\Payment\PaymentCancellationServiceInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Tests\TestCase;

/** Boleto ponta a ponta: banco, rota e validators reais, só a Getnet é simulada. */
class PaymentInvoiceTest extends TestCase
{
    private const URL = 'https://api.pre.globalgetnet.com/dpm/payments-gwproxy/v2/payments/boleto';

    private const INFO_URL = 'https://api.pre.globalgetnet.com/dpm/hub-payment-info/v1/payments/info/';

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
    public function it_generates_a_boleto_with_the_course_price_for_the_logged_user()
    {
        $user = $this->student();
        $course = Course::factory()->create(['price' => 8900]);
        Http::fake([self::URL => Http::response($this->boletoResponse(), 201)]);

        $response = $this->actingAs($user)->postJson('/api/payments/invoice', [
            'course_id' => $course->id,
            'value_paid' => 1,
            'user_id' => 999999,
            'billing_address' => ['city' => 'Porto Alegre', 'state' => 'RS'],
        ], self::HEADERS)->assertSuccessful();

        $payment = Payment::where('course_id', $course->id)->sole();
        $this->assertSame($user->id, $payment->user_id);
        $this->assertSame(8900, $payment->value_paid);
        $this->assertSame('boleto-1', $payment->transaction_id);
        $this->assertSame(PaymentStatus::REGISTERED, $payment->status);
        $this->assertNotNull($payment->key_invoice);

        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request['idempotency_key'] === $payment->key_invoice
            && $request['data']['amount'] === 8900
            && $request['data']['payment'] === ['payment_method' => 'BOLETO']
            && $request['data']['order']['order_id'] === $payment->order_id
            && $request['data']['customer']['document_number'] === '12345678901'
            && $request['data']['customer']['billing_address'] === ['city' => 'Porto Alegre', 'state' => 'RS']
            && strlen($request['data']['boleto']['document_number']) === 15);

        $response->assertJsonPath('data.slip_bar_code', '0339377550')
            ->assertJsonPath('data.slip_pdf_url', 'https://api.pre.globalgetnet.com/v1/payments/boleto/boleto-1/pdf');
        $this->assertStringStartsWith('2030-11-16', $response->json('data.due_date'));
        $this->assertDatabaseMissing('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(PaymentCheckStatusJob::class);
        Queue::assertNotPushed(NfseQueueJob::class);
    }

    #[Test]
    public function it_enrolls_when_the_boleto_is_already_paid_on_creation()
    {
        $course = Course::factory()->create(['price' => 8900]);
        Http::fake([self::URL => Http::response(['status' => 'PAID', 'payment_id' => 'boleto-1'], 201)]);

        $this->actingAs($this->student())
            ->postJson('/api/payments/invoice', ['course_id' => $course->id], self::HEADERS)
            ->assertSuccessful();

        $payment = Payment::where('course_id', $course->id)->sole();
        $this->assertSame(PaymentStatus::PAID, $payment->status);
        $this->assertDatabaseHas('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(NfseQueueJob::class, 1);
    }

    #[Test]
    public function it_marks_the_payment_when_the_gateway_refuses()
    {
        $course = Course::factory()->create(['price' => 8900]);
        Http::fake([self::URL => Http::response(['status' => 'ERROR', 'payment_id' => 'boleto-1'], 201)]);

        $this->actingAs($this->student())
            ->postJson('/api/payments/invoice', ['course_id' => $course->id], self::HEADERS)
            ->assertStatus(400);

        $this->assertSame(PaymentStatus::ERROR, Payment::where('course_id', $course->id)->sole()->status);
        Queue::assertNotPushed(PaymentCheckStatusJob::class);
    }

    #[Test]
    public function it_requires_the_user_document_before_creating_anything()
    {
        $course = Course::factory()->create(['price' => 8900]);
        $user = $this->student('123');

        $this->actingAs($user)
            ->postJson('/api/payments/invoice', ['course_id' => $course->id], self::HEADERS)
            ->assertStatus(400);

        $this->assertDatabaseMissing('payments', ['course_id' => $course->id]);
        Http::assertNothingSent();
    }

    #[Test]
    public function it_enrolls_when_the_query_reports_the_boleto_as_paid()
    {
        $payment = $this->payment(['status' => 'REGISTERED']);
        Http::fake([self::INFO_URL . 'boleto-1' => Http::response(['payment_id' => 'boleto-1', 'status' => 'PAID'])]);

        app(PaymentRecordManagementActionInterface::class)->getTransaction($payment);

        $this->assertSame(PaymentStatus::PAID, $payment->fresh()->status);
        $this->assertDatabaseHas('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(NfseQueueJob::class, 1);
    }

    #[Test]
    public function it_cancels_an_open_boleto_only_locally_and_does_not_reopen_it()
    {
        $payment = $this->payment(['status' => 'REGISTERED']);
        Http::fake([self::INFO_URL . 'boleto-1' => Http::response(['payment_id' => 'boleto-1', 'status' => 'REGISTERED'])]);

        app(PaymentCancellationServiceInterface::class)->cancel($payment->id);
        Http::assertNothingSent();
        app(PaymentRecordManagementActionInterface::class)->getTransaction($payment->fresh());

        $this->assertSame(PaymentStatus::CANCELED, $payment->fresh()->status);
    }

    #[Test]
    #[DataProvider('paidStatuses')]
    public function it_refuses_to_cancel_a_paid_boleto(string $status)
    {
        $payment = $this->payment(['status' => $status]);

        $this->expectException(BadRequestHttpException::class);

        app(PaymentCancellationServiceInterface::class)->cancel($payment->id);
    }

    public static function paidStatuses(): array
    {
        return [['PAID']];
    }

    private function student(?string $document = '123.456.789-01')
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $user->forceFill(['user_doc' => $document])->save();

        return $user;
    }

    private function payment(array $override = []): Payment
    {
        return Payment::factory()->boleto()->create(array_merge([
            'transaction_id' => 'boleto-1',
            'value_paid' => 8900,
        ], $override));
    }

    private function boletoResponse(): array
    {
        return [
            'payment_id' => 'boleto-1',
            'amount' => 8900,
            'status' => 'REGISTERED',
            'boleto' => ['bar_code' => '0339377550', 'expiration_date' => '16/11/2030'],
            '_links' => [['href' => '/v1/payments/boleto/boleto-1/pdf', 'rel' => 'boleto_pdf', 'type' => 'GET']],
        ];
    }
}
