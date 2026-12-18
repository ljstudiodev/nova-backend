<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Actions\Contracts\PaymentsActionInterface;
use App\DTO\Response\Payment\PaymentCreateAuthorizeResponseDTO;
use App\DTO\Service\Payment\PaymentCreateAuthorizeServiceDTO;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PaymentsActionTest extends TestCase
{
    private const PAYMENTS_URL = 'https://api.pre.globalgetnet.com/dpm/payments-gwproxy/v2/payments';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.getnet.pre_domain' => 'https://api.pre.globalgetnet.com']);

        $auth = $this->createMock(PaymentAuthActionInterface::class);
        $auth->method('authenticationToken')->willReturn('token-123');
        app()->instance(PaymentAuthActionInterface::class, $auth);

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_posts_the_body_as_json_with_bearer_token_and_no_empty_fields()
    {
        Http::fake([self::PAYMENTS_URL => Http::response($this->approvedBody())]);

        $this->action()->createAuthorize($this->dto());

        Http::assertSent(function (Request $request) {
            $body = $request->data();

            return $request->url() === self::PAYMENTS_URL
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer token-123')
                && $request->isJson()
                && $body['idempotency_key'] === 'key-1'
                && $body['order_id'] === 'IE-testing-1'
                && $body['data']['amount'] === 6000
                && $body['data']['currency'] === 'BRL'
                && $body['data']['payment']['payment_method'] === 'CREDIT'
                && $body['data']['payment']['transaction_type'] === 'INSTALL_NO_INTEREST'
                && $body['data']['payment']['number_installments'] === 3
                && $body['data']['payment']['card']['number'] === '4111111111111111'
                && ! array_key_exists('cashout', $body['data'])
                && ! array_key_exists('wallet', $body['data']['payment'])
                && ! in_array(null, $body['data']['payment']['card'], true);
        });
    }

    #[Test]
    public function it_returns_the_response_dto()
    {
        Http::fake([self::PAYMENTS_URL => Http::response($this->approvedBody())]);

        $response = $this->action()->createAuthorize($this->dto());

        $this->assertInstanceOf(PaymentCreateAuthorizeResponseDTO::class, $response);
        $this->assertSame('APPROVED', $response->status);
        $this->assertSame('pay-1', $response->payment_id);
        $this->assertSame('pay-1', $response->transaction_id);
        $this->assertSame('MASTERCARD', $response->brand);
    }

    #[Test]
    public function it_returns_a_denied_response_without_throwing()
    {
        Http::fake([self::PAYMENTS_URL => Http::response(['status' => 'DENIED', 'reason_code' => '51'])]);

        $response = $this->action()->createAuthorize($this->dto());

        $this->assertSame('DENIED', $response->status);
        $this->assertSame('51', $response->reason_code);
    }

    #[Test]
    public function it_aborts_with_the_gateway_status_on_http_error()
    {
        Http::fake([self::PAYMENTS_URL => Http::response(['error' => 'x'], 422)]);

        try {
            $this->action()->createAuthorize($this->dto());
            $this->fail('Expected an HttpException.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
    }

    #[Test]
    public function it_aborts_with_502_when_the_response_has_no_json_body()
    {
        Http::fake([self::PAYMENTS_URL => Http::response('', 200)]);

        try {
            $this->action()->createAuthorize($this->dto());
            $this->fail('Expected an HttpException.');
        } catch (HttpException $e) {
            $this->assertSame(502, $e->getStatusCode());
        }
    }

    #[Test]
    public function it_fails_when_the_response_has_an_unknown_status()
    {
        Http::fake([self::PAYMENTS_URL => Http::response(['status' => 'WHATEVER'])]);

        $this->expectException(ValidationException::class);
        $this->action()->createAuthorize($this->dto());
    }

    #[Test]
    public function it_does_not_call_the_gateway_when_the_request_is_invalid()
    {
        Http::fake();

        try {
            $this->action()->createAuthorize($this->dto(['order_id' => null]));
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException) {
            Http::assertNothingSent();
        }
    }

    private function action(): PaymentsActionInterface
    {
        return app(PaymentsActionInterface::class);
    }

    private function dto(array $override = []): PaymentCreateAuthorizeServiceDTO
    {
        return PaymentCreateAuthorizeServiceDTO::fromArray(array_merge([
            'idempotency_key' => 'key-1',
            'order_id' => 'IE-testing-1',
            'amount' => 6000,
            'currency' => 'BRL',
            'payment_method' => 'CREDIT',
            'transaction_type' => 'INSTALL_NO_INTEREST',
            'number_installments' => 3,
            'card_number' => '4111111111111111',
            'card_expiration_month' => '12',
            'card_expiration_year' => '30',
            'card_cardholder_name' => 'ALUNO TESTE',
            'card_security_code' => '123',
            'card_brand' => 'VISA',
        ], $override));
    }

    private function approvedBody(): array
    {
        return [
            'status' => 'APPROVED',
            'payment_id' => 'pay-1',
            'transaction_id' => 'pay-1',
            'brand' => 'MASTERCARD',
            'amount' => '6000',
        ];
    }
}
