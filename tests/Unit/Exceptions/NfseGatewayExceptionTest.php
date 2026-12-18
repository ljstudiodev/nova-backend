<?php

namespace Tests\Unit\Exceptions;

use App\Exceptions\NfseGatewayException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseGatewayExceptionTest extends TestCase
{
    #[Test]
    public function it_exposes_the_message_and_status_code()
    {
        $exception = new NfseGatewayException('Nenhum certificado A1 válido encontrado para o projeto.', 422);

        $this->assertSame('Nenhum certificado A1 válido encontrado para o projeto.', $exception->getMessage());
        $this->assertSame(422, $exception->getStatusCode());
    }

    #[Test]
    public function it_defaults_status_code_to_502()
    {
        $exception = new NfseGatewayException('Gateway indisponível');

        $this->assertSame(502, $exception->getStatusCode());
    }

    #[Test]
    public function it_is_throwable_and_catchable_as_exception()
    {
        try {
            throw new NfseGatewayException('Erro simulado', 500);
        } catch (\Exception $e) {
            $this->assertInstanceOf(NfseGatewayException::class, $e);
            $this->assertSame(500, $e->getStatusCode());
            return;
        }

        $this->fail('Exception was not thrown.');
    }
}
