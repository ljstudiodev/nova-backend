<?php

namespace Tests\Unit\Controller;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Enums\Payment\Payment3DSStatus;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RoleNames;
use App\Events\ActivityStoreEvent;
use App\Models\Course;
use App\Models\Payment;
use App\Models\PaymentAuthentication;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** 3DS ponta a ponta: banco, rotas e validators reais, só a Getnet é simulada. */
class PaymentAuthenticationTest extends TestCase
{
    private const BASE = 'https://api.pre.globalgetnet.com';

    private const TOKEN = self::BASE . '/dpm/cofre-gw-proxy/v1/tokens/card';

    private const INIT = self::BASE . '/dpm/security-gwproxy/v2/enrolments-initial';

    private const CONTINUE = self::BASE . '/dpm/security-gwproxy/v2/enrolments-continue';

    private const VALIDATE = self::BASE . '/dpm/security-gwproxy/v2/validations';

    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // o cast encrypted do cavv precisa de chave, e o ambiente de teste não define uma
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);

        config([
            'services.getnet.pre_domain' => self::BASE,
            'services.getnet.three_ds_term_url' => 'https://example.test/3ds',
        ]);

        $auth = $this->createMock(PaymentAuthActionInterface::class);
        $auth->method('authenticationToken')->willReturn('token-123');
        app()->instance(PaymentAuthActionInterface::class, $auth);

        Http::preventStrayRequests();
        Event::fake([ActivityStoreEvent::class]);
    }

    #[Test]
    public function it_runs_init_continue_and_validate()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->actingAs($user);
        Http::fake([
            self::TOKEN => Http::response(['number_token' => 'tok-1']),
            self::INIT => Http::response(['transaction_id' => 'tds-1', 'status' => 'Pending Enrolment Continue', 'xid' => 'xid-1', 'tds_method_content' => '<html></html>']),
            self::CONTINUE => Http::response(['transaction_id' => 'tds-1', 'status' => 'Pending Challenge', 'acs_redirect_form' => ['action_url' => 'https://bank.test']]),
            self::VALIDATE => Http::response(['transaction_id' => 'tds-1', 'status' => 'Authenticated', 'eci' => '05', 'cavv' => 'secret-cavv']),
        ]);

        $md = $this->init()->assertSuccessful()
            ->assertJsonPath('data.status', 'Pending Enrolment Continue')
            ->assertJsonPath('data.tds_method_content', '<html></html>')
            ->json('data.md');

        $this->post3ds('continue3DS', ['md' => $md])->assertSuccessful()
            ->assertJsonPath('data.acs_redirect_form.action_url', 'https://bank.test');

        $this->post3ds('validate3DS', ['md' => $md, 'token' => 'bank-token'])->assertSuccessful()
            ->assertJsonPath('data.status', 'Authenticated')
            ->assertJsonMissingPath('data.cavv');

        $authentication = PaymentAuthentication::sole();
        // impressão digital do cartão autenticado, nunca o número
        $this->assertSame(hash_hmac('sha256', '4000000000001000', config('app.key')), $authentication->card_fingerprint);
        $this->assertSame('secret-cavv', $authentication->cavv);
        $this->assertNotSame('secret-cavv', DB::table('payment_authentications')->value('cavv'));
        $this->assertSame($user->id, $authentication->payment->user_id);
        $this->assertSame(8900, $authentication->payment->value_paid);
        $this->assertSame(PaymentStatus::PENDING, $authentication->payment->status);
        Http::assertSent(fn (Request $request) => $request->url() === self::INIT
            && $request['md'] === $md
            && $request['amount'] === 8900
            && $request['payment_method']['number_token'] === 'tok-1');
        Http::assertSent(fn (Request $request) => $request->url() === self::CONTINUE
            && $request->data() === ['transaction_id' => 'tds-1', 'xid' => 'xid-1']);
    }

    #[Test]
    public function it_denies_the_payment_when_the_bank_refuses()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value));
        Http::fake([
            self::TOKEN => Http::response(['number_token' => 'tok-1']),
            self::INIT => Http::response(['status' => 'Denied']),
        ]);

        $this->init()->assertStatus(400);

        $this->assertSame(PaymentStatus::DENIED, Payment::sole()->status);
        $this->assertSame(0, PaymentAuthentication::count());
    }

    #[Test]
    public function it_blocks_a_step_out_of_order_and_another_user()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value));
        Http::fake([
            self::TOKEN => Http::response(['number_token' => 'tok-1']),
            self::INIT => Http::response(['transaction_id' => 'tds-1', 'status' => 'Pending Enrolment Continue']),
        ]);
        $md = $this->init()->json('data.md');

        $this->post3ds('validate3DS', ['md' => $md, 'token' => 'bank-token'])->assertStatus(400);

        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value));
        $this->post3ds('continue3DS', ['md' => $md])->assertStatus(403);

        $this->assertSame(Payment3DSStatus::PENDING_ENROLMENT_CONTINUE, PaymentAuthentication::sole()->status);
    }

    #[Test]
    public function it_cancels_the_previous_pending_payment_on_a_new_attempt()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value));
        Http::fake([
            self::TOKEN => Http::response(['number_token' => 'tok-1']),
            self::INIT => Http::sequence()
                ->push(['transaction_id' => 'tds-1', 'status' => 'Pending Enrolment Continue'])
                ->push(['transaction_id' => 'tds-2', 'status' => 'Pending Enrolment Continue']),
        ]);
        $course = Course::factory()->create(['price' => 8900]);

        $this->init($course)->assertSuccessful();
        $this->init($course)->assertSuccessful();

        $this->assertSame(
            [PaymentStatus::CANCELED, PaymentStatus::PENDING],
            Payment::orderBy('id')->get()->pluck('status')->all()
        );
    }

    #[Test]
    public function it_denies_the_payment_when_the_init_refuses_with_a_transaction()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value));
        Http::fake([
            self::TOKEN => Http::response(['number_token' => 'tok-1']),
            self::INIT => Http::response(['transaction_id' => 'tds-1', 'status' => 'Denied']),
        ]);

        $this->init()->assertStatus(400);

        $this->assertSame(PaymentStatus::DENIED, Payment::sole()->status);
        $this->assertSame(Payment3DSStatus::DENIED, PaymentAuthentication::sole()->status);
    }

    #[Test]
    public function it_denies_the_payment_when_a_later_step_refuses()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value));
        Http::fake([
            self::TOKEN => Http::response(['number_token' => 'tok-1']),
            self::INIT => Http::response(['transaction_id' => 'tds-1', 'status' => 'Pending Enrolment Continue']),
            self::CONTINUE => Http::response(['transaction_id' => 'tds-1', 'status' => 'Denied']),
        ]);
        $md = $this->init()->json('data.md');

        $this->post3ds('continue3DS', ['md' => $md])->assertStatus(400);

        $this->assertSame(PaymentStatus::DENIED, Payment::sole()->status);
        $this->assertSame(Payment3DSStatus::DENIED, PaymentAuthentication::sole()->status);
    }

    #[Test]
    public function it_rejects_a_validation_that_belongs_to_another_attempt()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value));
        Http::fake([
            self::TOKEN => Http::response(['number_token' => 'tok-1']),
            self::INIT => Http::response(['transaction_id' => 'tds-1', 'status' => 'Pending Challenge']),
            self::VALIDATE => Http::response(['transaction_id' => 'tds-other', 'md' => 'md-other', 'status' => 'Authenticated']),
        ]);
        $md = $this->init()->json('data.md');

        $this->post3ds('validate3DS', ['md' => $md, 'token' => 'bank-token'])->assertStatus(400);

        $this->assertSame(Payment3DSStatus::PENDING_CHALLENGE, PaymentAuthentication::sole()->status);
    }

    #[Test]
    public function it_returns_404_for_an_unknown_md()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value));

        $this->post3ds('continue3DS', ['md' => '00000000-0000-0000-0000-000000000000'])->assertStatus(404);

        Http::assertNothingSent();
    }

    private function init(?Course $course = null)
    {
        $course ??= Course::factory()->create(['price' => 8900]);

        return $this->post3ds('init3DS', [
            'course_id' => $course->id,
            'payment_method' => 'CREDIT',
            'card_number' => '4000000000001000',
            'card_expiration_month' => '12',
            'card_expiration_year' => '30',
            'card_security_code' => '123',
        ]);
    }

    private function post3ds(string $step, array $body)
    {
        return $this->postJson("/api/payments-authentication/$step", $body, self::HEADERS);
    }
}
