<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\NfeActions\NfseCreateApiAction;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Exceptions\NfseGatewayException;
use App\Validators\Nfe\NfseApiResponseValidator;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseCreateApiActionTest extends TestCase
{
    private function dto(string $doc = '52998224725'): NfseServiceDTO
    {
        return NfseServiceDTO::fromArray([
            'doc' => $doc,
            'name' => 'John Doe',
            'value' => 5000,
            'tax' => 2.0,
            'description' => 'Contrato de prestação de serviços',
        ]);
    }

    #[Test]
    public function it_returns_a_create_response_dto_on_success()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/emitir' => Http::response([
                'queued' => true,
                'invoiceId' => 'inv_abc123',
                'status' => 'queued',
            ], 200),
        ]);

        $dtoResponse = (new NfseCreateApiAction(new NfseApiResponseValidator()))->execute($this->dto());

        $this->assertTrue($dtoResponse->queued);
        $this->assertSame('inv_abc123', $dtoResponse->invoice_id);
        $this->assertSame('queued', $dtoResponse->status);
    }

    #[Test]
    public function it_sends_cpf_field_when_doc_has_11_digits()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/emitir' => Http::response([
                'queued' => true,
                'invoiceId' => 'inv_1',
                'status' => 'queued',
            ], 200),
        ]);

        (new NfseCreateApiAction(new NfseApiResponseValidator()))->execute($this->dto('52998224725'));

        Http::assertSent(function ($request) {
            return $request['tomador']['cpf'] === '52998224725'
                && !isset($request['tomador']['cnpj']);
        });
    }

    #[Test]
    public function it_sends_cnpj_field_when_doc_has_14_digits()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/emitir' => Http::response([
                'queued' => true,
                'invoiceId' => 'inv_1',
                'status' => 'queued',
            ], 200),
        ]);

        (new NfseCreateApiAction(new NfseApiResponseValidator()))->execute($this->dto('11222333000181'));

        Http::assertSent(function ($request) {
            return $request['tomador']['cnpj'] === '11222333000181'
                && !isset($request['tomador']['cpf']);
        });
    }

    #[Test]
    public function it_throws_gateway_exception_when_request_fails()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/emitir' => Http::response([
                'error' => 'Nenhum certificado A1 válido encontrado para o projeto.',
            ], 422),
        ]);

        $this->expectException(NfseGatewayException::class);
        $this->expectExceptionMessage('Nenhum certificado A1 válido encontrado para o projeto.');

        try {
            (new NfseCreateApiAction(new NfseApiResponseValidator()))->execute($this->dto());
        } catch (NfseGatewayException $e) {
            $this->assertSame(422, $e->getStatusCode());
            throw $e;
        }
    }

    #[Test]
    public function it_throws_gateway_exception_with_body_when_error_key_is_absent()
    {
        Http::fake([
            'platform.notaas.com.br/api/v1/emitir' => Http::response('Internal Server Error', 500),
        ]);

        $this->expectException(NfseGatewayException::class);

        try {
            (new NfseCreateApiAction(new NfseApiResponseValidator()))->execute($this->dto());
        } catch (NfseGatewayException $e) {
            $this->assertSame(500, $e->getStatusCode());
            throw $e;
        }
    }
}
