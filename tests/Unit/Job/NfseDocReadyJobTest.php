<?php

namespace Tests\Unit\Job;

use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use App\Exceptions\NfseGatewayException;
use App\Jobs\NfseDocReadyJob;
use App\Services\Contracts\Nfse\NfseWebhookServiceInterface;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseDocReadyJobTest extends TestCase
{
    private function dto(): NfseWebhookServiceDTO
    {
        return NfseWebhookServiceDTO::fromArray(['status' => 'nfse.documents_ready', 'invoice_id' => 'inv_abc123']);
    }

    #[Test]
    public function it_has_the_expected_tries_and_backoff()
    {
        $job = new NfseDocReadyJob($this->dto());

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30, 90], $job->backoff);
    }

    #[Test]
    public function it_invokes_doc_ready_webhook_on_the_service_when_handled()
    {
        $dto = $this->dto();

        $service = Mockery::mock(NfseWebhookServiceInterface::class);
        $service->shouldReceive('docReadyWebhook')->once()->with($dto);

        (new NfseDocReadyJob($dto))->handle($service);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_the_job_without_rethrowing_on_a_client_error()
    {
        $service = Mockery::mock(NfseWebhookServiceInterface::class);
        $service->shouldReceive('docReadyWebhook')->once()->andThrow(new NfseGatewayException('bad request', 404));

        (new NfseDocReadyJob($this->dto()))->handle($service);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rethrows_on_a_server_error_so_the_queue_retries()
    {
        $service = Mockery::mock(NfseWebhookServiceInterface::class);
        $service->shouldReceive('docReadyWebhook')->once()->andThrow(new NfseGatewayException('down', 502));

        $this->expectException(NfseGatewayException::class);

        (new NfseDocReadyJob($this->dto()))->handle($service);
    }

    #[Test]
    public function it_is_dispatchable_to_queue()
    {
        Queue::fake();

        NfseDocReadyJob::dispatch($this->dto());

        Queue::assertPushed(NfseDocReadyJob::class);
    }
}
