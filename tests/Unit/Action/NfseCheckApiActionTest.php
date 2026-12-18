<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\NfeActions\NfseCheckApiAction;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Exceptions\NfseGatewayException;
use App\Validators\Nfe\NfseApiResponseValidator;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseCheckApiActionTest extends TestCase
{
    private function dto(): NfseServiceDTO
    {
        return NfseServiceDTO::fromArray(['invoice_id' => 'inv_abc123']);
    }

    #[Test]
    public function it_returns_a_check_response_dto_on_success()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/invoices/inv_abc123/status' => Http::response([
                'status' => 'issued',
                'chNFSe' => '4321000001234',
                'numeroNfe' => '00001',
                'emittedAt' => '2026-03-12T19:00:00Z',
                'pdfUrl' => 'https://example.com/nfse.pdf',
            ], 200),
        ]);

        $dtoResponse = (new NfseCheckApiAction(new NfseApiResponseValidator()))->execute($this->dto());

        $this->assertSame('4321000001234', $dtoResponse->chNFSe);
        $this->assertSame('00001', $dtoResponse->numeroNfe);
        $this->assertSame('https://example.com/nfse.pdf', $dtoResponse->pdfUrl);
    }

    #[Test]
    public function it_calls_the_status_endpoint_with_get()
    {
        Http::fake([
            'platform.notaas.com.br/*' => Http::response(['status' => 'processing'], 200),
        ]);

        (new NfseCheckApiAction(new NfseApiResponseValidator()))->execute($this->dto());

        Http::assertSent(function ($request) {
            return $request->method() === 'GET'
                && str_contains($request->url(), '/invoices/inv_abc123/status');
        });
    }

    #[Test]
    public function it_throws_gateway_exception_when_request_fails()
    {
        Http::fake([
            'platform.notaas.com.br/*' => Http::response(['error' => 'Invoice not found'], 404),
        ]);

        $this->expectException(NfseGatewayException::class);

        try {
            (new NfseCheckApiAction(new NfseApiResponseValidator()))->execute($this->dto());
        } catch (NfseGatewayException $e) {
            $this->assertSame(404, $e->getStatusCode());
            throw $e;
        }
    }
}
