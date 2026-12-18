<?php

namespace Tests\Unit\Controller;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Enums\ActivityTypes;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RoleNames;
use App\Events\ActivityStoreEvent;
use App\Jobs\PaymentCheckStatusJob;
use App\Models\Course;
use App\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Endpoint do PIX: banco, rota e validators reais, só a Getnet é simulada. */
class PaymentPixTest extends TestCase
{
    private const URL = 'https://api.pre.globalgetnet.com/dpm/payments-gwproxy/v2/payments/qrcode/pix';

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
    public function it_generates_a_pix_with_the_course_price_for_the_logged_user()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create(['price' => 8900]);
        Http::fake([self::URL => Http::response([
            'payment_id' => 'pix-1',
            'status' => 'PENDING',
            'additional_data' => ['qr_code' => '000201pix', 'expiration_date_qrcode' => '2030-01-01T10:00:00'],
        ], 201)]);

        $response = $this->actingAs($user)->postJson('/api/payments/pix', [
            'course_id' => $course->id,
            'value_paid' => 1,
            'user_id' => 999999,
        ], self::HEADERS)->assertSuccessful();

        $payment = Payment::where('course_id', $course->id)->sole();
        $this->assertSame($user->id, $payment->user_id);
        $this->assertSame(8900, $payment->value_paid);
        $this->assertSame('pix-1', $payment->transaction_id);
        $this->assertSame(PaymentStatus::PENDING, $payment->status);

        $response->assertJsonPath('data.pix_copy_paste', '000201pix');
        $this->assertStringStartsWith('2030-01-01', $response->json('data.due_date'));
        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request['amount'] === 8900
            && $request['customer_id'] === (string) $user->id);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) => in_array(
            $event->dto->activity_type,
            [ActivityTypes::CREATE, ActivityTypes::CREATE->value],
            true
        ));
        Queue::assertPushed(PaymentCheckStatusJob::class);
    }

    #[Test]
    public function it_returns_400_when_the_gateway_refuses()
    {
        $course = Course::factory()->create(['price' => 8900]);
        Http::fake([self::URL => Http::response(['payment_id' => 'pix-1', 'status' => 'DENIED'], 201)]);

        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value))
            ->postJson('/api/payments/pix', ['course_id' => $course->id], self::HEADERS)
            ->assertStatus(400);

        $this->assertSame(PaymentStatus::DENIED, Payment::where('course_id', $course->id)->sole()->status);
        Event::assertNotDispatched(ActivityStoreEvent::class);
    }

    #[Test]
    public function it_returns_422_for_a_free_course_without_calling_the_gateway()
    {
        $course = Course::factory()->create(['price' => 0]);

        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value))
            ->postJson('/api/payments/pix', ['course_id' => $course->id], self::HEADERS)
            ->assertStatus(422);

        $this->assertDatabaseMissing('payments', ['course_id' => $course->id]);
        Http::assertNothingSent();
    }

    #[Test]
    public function it_requires_authentication()
    {
        $this->postJson('/api/payments/pix', ['course_id' => 1], self::HEADERS)->assertStatus(401);

        Http::assertNothingSent();
    }
}
