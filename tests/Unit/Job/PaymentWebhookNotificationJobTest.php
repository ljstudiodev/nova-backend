<?php

namespace Tests\Unit\Job;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use App\Jobs\PaymentWebhookNotificationJob;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentWebhookNotificationJobTest extends TestCase
{
    #[Test]
    public function it_queries_the_payment_of_the_transaction()
    {
        $payment = Payment::factory()->create(['transaction_id' => 'pay-1']);
        $action = Mockery::mock(PaymentRecordManagementActionInterface::class);
        $action->shouldReceive('getTransaction')->once()
            ->with(Mockery::on(fn (Payment $found) => $found->is($payment)))
            // o retorno precisa ser real: o DTO é readonly e o Mockery não consegue imitá-lo
            ->andReturn(PaymentGetTransactionResponseDTO::fromResponse((object) ['payment_id' => 'pay-1', 'status' => 'PENDING']));

        (new PaymentWebhookNotificationJob('pay-1'))->handle($this->repository(), $action);
    }

    #[Test]
    public function it_tries_again_later_when_the_payment_is_not_found_yet()
    {
        $job = (new PaymentWebhookNotificationJob('unknown'))->withFakeQueueInteractions();

        $job->handle($this->repository(), $this->unusedAction());

        $job->assertReleased(30);
    }

    #[Test]
    public function it_gives_up_and_logs_on_the_last_attempt()
    {
        Log::spy();
        $job = (new PaymentWebhookNotificationJob('unknown'))->withFakeQueueInteractions();
        $job->job->attempts = 3;

        $job->handle($this->repository(), $this->unusedAction());

        $job->assertNotReleased();
        Log::shouldHaveReceived('warning')->once();
    }

    private function repository(): PaymentRepositoryInterface
    {
        return app(PaymentRepositoryInterface::class);
    }

    private function unusedAction(): PaymentRecordManagementActionInterface
    {
        $action = Mockery::mock(PaymentRecordManagementActionInterface::class);
        $action->shouldNotReceive('getTransaction');

        return $action;
    }
}
