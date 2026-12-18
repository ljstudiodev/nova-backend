<?php

namespace Tests\Unit\Job;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use App\Jobs\PaymentCheckStatusJob;
use App\Models\Payment;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentCheckStatusTest extends TestCase
{
    #[Test]
    public function it_queries_the_transaction_with_the_payment_when_handled()
    {
        $payment = Payment::factory()->create(['transaction_id' => 'tx_abc123']);

        $action = Mockery::mock(PaymentRecordManagementActionInterface::class);
        $action->shouldReceive('getTransaction')
            ->once()
            ->with($payment)
            ->andReturn($this->gatewayDto('tx_abc123', 'APPROVED'));

        (new PaymentCheckStatusJob($payment))->handle($action);
    }

    #[Test]
    public function it_is_dispatchable_to_queue()
    {
        Queue::fake();

        $payment = Payment::factory()->create();

        PaymentCheckStatusJob::dispatch($payment);

        Queue::assertPushed(PaymentCheckStatusJob::class, function (PaymentCheckStatusJob $job) use ($payment) {
            $reflection = new \ReflectionClass($job);
            $property = $reflection->getProperty('payment');
            $property->setAccessible(true);

            return $property->getValue($job)->is($payment);
        });
    }

    #[Test]
    public function it_lets_the_action_failure_bubble_up_so_the_queue_can_retry()
    {
        $action = Mockery::mock(PaymentRecordManagementActionInterface::class);
        $action->shouldReceive('getTransaction')->once()->andThrow(new \RuntimeException('gateway down'));

        $this->expectException(\RuntimeException::class);

        (new PaymentCheckStatusJob(Payment::factory()->create()))->handle($action);
    }

    private function gatewayDto(string $paymentId, string $status): PaymentGetTransactionResponseDTO
    {
        return PaymentGetTransactionResponseDTO::fromResponse((object) json_decode(json_encode(['payment_id' => $paymentId, 'status' => $status])));
    }
}
