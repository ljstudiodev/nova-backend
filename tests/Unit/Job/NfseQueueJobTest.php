<?php

namespace Tests\Unit\Job;

use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\Payment\PaymentStatus;
use App\Exceptions\NfseGatewayException;
use App\Jobs\NfseQueueJob;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Contracts\Nfse\NfseServiceInterface;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseQueueJobTest extends TestCase
{
    private function dto(): NfseServiceDTO
    {
        return NfseServiceDTO::fromArray(['payment_id' => 1]);
    }

    private function paidPaymentRepository(): PaymentRepositoryInterface
    {
        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPaymentById')->with(1)->andReturn(new Payment(['status' => PaymentStatus::APPROVED->value]));

        return $repository;
    }

    #[Test]
    public function it_has_the_expected_tries_and_backoff()
    {
        $job = new NfseQueueJob($this->dto());

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30, 90], $job->backoff);
    }

    #[Test]
    public function it_invokes_queue_on_the_service_when_handled()
    {
        $dto = $this->dto();

        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('queue')->once()->with($dto);

        (new NfseQueueJob($dto))->handle($service, $this->paidPaymentRepository());

        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_the_job_without_rethrowing_on_a_client_error()
    {
        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('queue')->once()->andThrow(new NfseGatewayException('bad request', 400));

        (new NfseQueueJob($this->dto()))->handle($service, $this->paidPaymentRepository());

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rethrows_on_a_server_error_so_the_queue_retries()
    {
        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('queue')->once()->andThrow(new NfseGatewayException('down', 503));

        $this->expectException(NfseGatewayException::class);

        (new NfseQueueJob($this->dto()))->handle($service, $this->paidPaymentRepository());
    }

    #[Test]
    public function it_is_dispatchable_to_queue()
    {
        Queue::fake();

        NfseQueueJob::dispatch($this->dto());

        Queue::assertPushed(NfseQueueJob::class);
    }
}
