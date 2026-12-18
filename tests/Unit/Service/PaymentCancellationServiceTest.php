<?php

namespace Tests\Unit\Service;

use App\Enums\Payment\PaymentStatus;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Implementation\Payment\PaymentCancellationService;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Tests\TestCase;

/** Regras do cancelamento com o repository simulado; o fluxo completo está em PaymentCancelTest. */
class PaymentCancellationServiceTest extends TestCase
{
    #[Test]
    public function it_refuses_to_cancel_a_free_payment_without_touching_status()
    {
        $payment = Payment::factory()->free()->pending()->create();

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPaymentById')->once()->with($payment->id)->andReturn($payment);
        $repository->shouldNotReceive('update');

        $this->expectException(BadRequestHttpException::class);
        ($this->make(PaymentCancellationService::class, $repository))->cancel($payment->id);
    }

    #[Test]
    public function it_marks_the_payment_as_canceled()
    {
        $payment = Payment::factory()->card()->pending()->create(['transaction_id' => null]);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPaymentById')->once()->with($payment->id)->andReturn($payment);
        $repository->shouldReceive('update')
            ->once()
            ->with($payment, Mockery::on(fn ($dto) => $dto->status === PaymentStatus::CANCELED->value))
            ->andReturn($payment);

        $result = ($this->make(PaymentCancellationService::class, $repository))->cancel($payment->id);

        $this->assertSame($payment->id, $result->id);
    }

    private function make(string $class, PaymentRepositoryInterface $repository)
    {
        return $this->app->makeWith($class, ['paymentRepository' => $repository]);
    }
}
