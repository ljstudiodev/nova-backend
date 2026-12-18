<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\NfeActions\NfseCancelApiAction;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Exceptions\NfseGatewayException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseCancelApiActionTest extends TestCase
{
    private function dto(): NfseServiceDTO
    {
        return NfseServiceDTO::fromArray(['invoice_id' => 'inv_abc123']);
    }

    #[Test]
    public function it_returns_null_on_success()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/cancelar' => Http::response([], 200),
        ]);

        $result = (new NfseCancelApiAction())->execute($this->dto());

        $this->assertNull($result);
    }

    #[Test]
    public function it_sends_the_invoice_id_in_the_request_body()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/cancelar' => Http::response([], 200),
        ]);

        (new NfseCancelApiAction())->execute($this->dto());

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request['invoiceId'] === 'inv_abc123';
        });
    }

    #[Test]
    public function it_throws_gateway_exception_when_request_fails()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/cancelar' => Http::response(['error' => 'Invoice already issued'], 409),
        ]);

        $this->expectException(NfseGatewayException::class);

        try {
            (new NfseCancelApiAction())->execute($this->dto());
        } catch (NfseGatewayException $e) {
            $this->assertSame(409, $e->getStatusCode());
            throw $e;
        }
    }
}
