<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\NfeActions\NfseDocPdfApiAction;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Exceptions\NfseGatewayException;
use App\Validators\Nfe\NfseApiResponseValidator;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseDocPdfApiActionTest extends TestCase
{
    private function dto(): NfseServiceDTO
    {
        return NfseServiceDTO::fromArray(['invoice_id' => 'inv_abc123']);
    }

    #[Test]
    public function it_returns_the_pdf_binary_on_success()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/invoices/inv_abc123/pdf' => Http::response('%PDF-1.4 fake binary content', 200),
        ]);

        $dtoResponse = (new NfseDocPdfApiAction(new NfseApiResponseValidator()))->execute($this->dto());

        $this->assertSame('%PDF-1.4 fake binary content', $dtoResponse->docBin);
    }

    #[Test]
    public function it_calls_the_pdf_endpoint_with_get()
    {
        Http::fake([
            'platform.notaas.com.br/*' => Http::response('%PDF-fake', 200),
        ]);

        (new NfseDocPdfApiAction(new NfseApiResponseValidator()))->execute($this->dto());

        Http::assertSent(function ($request) {
            return $request->method() === 'GET'
                && str_contains($request->url(), '/invoices/inv_abc123/pdf');
        });
    }

    #[Test]
    public function it_throws_validation_exception_when_response_is_not_a_pdf()
    {
        Http::fake([
            'platform.notaas.com.br/*' => Http::response('<html>not a pdf</html>', 200),
        ]);

        $this->expectException(ValidationException::class);
        (new NfseDocPdfApiAction(new NfseApiResponseValidator()))->execute($this->dto());
    }

    #[Test]
    public function it_throws_gateway_exception_when_request_fails()
    {
        Http::fake([
            'platform.notaas.com.br/*' => Http::response(['error' => 'Document not ready'], 409),
        ]);

        $this->expectException(NfseGatewayException::class);

        try {
            (new NfseDocPdfApiAction(new NfseApiResponseValidator()))->execute($this->dto());
        } catch (NfseGatewayException $e) {
            $this->assertSame(409, $e->getStatusCode());
            throw $e;
        }
    }
}
