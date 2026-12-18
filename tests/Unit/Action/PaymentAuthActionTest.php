<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\DTO\Service\Payment\PaymentAuthServiceDTO;
use App\Enums\Payment\PaymentGrantType;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PaymentAuthActionTest extends TestCase
{
    private const TOKEN_URL = 'https://api.pre.globalgetnet.com/authentication/oauth2/access_token';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'services.getnet.client_id' => 'client-id',
            'services.getnet.client_secret' => 'client-secret',
            'services.getnet.pre_domain' => 'https://api.pre.globalgetnet.com',
        ]);
        Cache::flush();
        Http::preventStrayRequests();
    }

    #[Test]
    public function it_requests_the_token_as_the_getnet_documentation_describes()
    {
        Http::fake([self::TOKEN_URL => Http::response($this->tokenBody())]);

        $this->assertSame('token-123', $this->authenticate());

        Http::assertSent(fn (Request $request) => $request->url() === self::TOKEN_URL
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Basic ' . base64_encode('client-id:client-secret'))
            && $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded')
            && $request->body() === 'grant_type=client_credentials');
    }

    #[Test]
    public function it_reuses_the_cached_token_until_it_is_about_to_expire()
    {
        Http::fake([self::TOKEN_URL => Http::response($this->tokenBody())]);

        $this->authenticate();
        $this->travel(3538)->seconds();
        $this->assertSame('token-123', $this->authenticate());
        Http::assertSentCount(1);

        $this->travel(2)->seconds();
        $this->authenticate();
        Http::assertSentCount(2);
    }

    #[Test]
    #[DataProvider('errorStatuses')]
    public function it_aborts_with_the_gateway_status_and_does_not_cache(int $status)
    {
        Http::fake([self::TOKEN_URL => Http::response(['error' => 'failure'], $status)]);

        $this->assertAbortsWith($status);
        $this->assertFalse(Cache::has('getnet:access_token:' . sha1('client-id')));
    }

    public static function errorStatuses(): array
    {
        return [[400], [401], [403], [429], [500], [503]];
    }

    #[Test]
    public function it_aborts_with_502_when_a_successful_response_has_no_json_body()
    {
        Http::fake([self::TOKEN_URL => Http::response('', 200)]);

        $this->assertAbortsWith(502);
    }

    #[Test]
    public function it_fails_when_the_response_has_no_access_token()
    {
        $body = $this->tokenBody();
        unset($body['access_token']);
        Http::fake([self::TOKEN_URL => Http::response($body)]);

        $this->expectException(ValidationException::class);
        $this->authenticate();
    }

    #[Test]
    public function it_does_not_call_the_gateway_without_a_grant_type()
    {
        Http::fake();

        try {
            app(PaymentAuthActionInterface::class)->authenticationToken(PaymentAuthServiceDTO::fromArray([]));
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException) {
            Http::assertNothingSent();
        }
    }

    private function authenticate(): string
    {
        return app(PaymentAuthActionInterface::class)->authenticationToken(
            PaymentAuthServiceDTO::fromArray(['grant_type' => PaymentGrantType::GRANT_TYPE])
        );
    }

    private function assertAbortsWith(int $status): void
    {
        try {
            $this->authenticate();
            $this->fail('Expected an HttpException.');
        } catch (HttpException $e) {
            $this->assertSame($status, $e->getStatusCode());
        }
    }

    private function tokenBody(): array
    {
        return [
            'access_token' => 'token-123',
            'scope' => 'digital-platform:gateway-api',
            'token_type' => 'Bearer',
            'expires_in' => 3599,
        ];
    }
}
