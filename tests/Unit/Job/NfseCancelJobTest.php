<?php

namespace Tests\Unit\Job;

use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Exceptions\NfseGatewayException;
use App\Jobs\NfseCancelJob;
use App\Services\Contracts\Nfse\NfseServiceInterface;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseCancelJobTest extends TestCase
{
    private function dto(): NfseServiceDTO
    {
        return NfseServiceDTO::fromArray(['invoice_id' => 'inv_abc123']);
    }

    #[Test]
    public function it_has_the_expected_tries_and_backoff()
    {
        $job = new NfseCancelJob($this->dto());

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30, 90], $job->backoff);
    }

    #[Test]
    public function it_invokes_cancel_on_the_service_when_handled()
    {
        $dto = $this->dto();

        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('cancel')->once()->with($dto);

        (new NfseCancelJob($dto))->handle($service);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_the_job_without_rethrowing_on_a_client_error()
    {
        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('cancel')->once()->andThrow(new NfseGatewayException('bad request', 404));

        (new NfseCancelJob($this->dto()))->handle($service);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rethrows_on_a_server_error_so_the_queue_retries()
    {
        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('cancel')->once()->andThrow(new NfseGatewayException('down', 500));

        $this->expectException(NfseGatewayException::class);

        (new NfseCancelJob($this->dto()))->handle($service);
    }

    #[Test]
    public function it_is_dispatchable_to_queue()
    {
        Queue::fake();

        NfseCancelJob::dispatch($this->dto());

        Queue::assertPushed(NfseCancelJob::class);
    }
}
