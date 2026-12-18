<?php

namespace App\Jobs;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\Models\Payment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PaymentCheckStatusJob implements ShouldQueue
{
    use Queueable;

    private Payment $payment;

    /**
     * Create a new job instance.
     */
    public function __construct(Payment $payment)
    {
        $this->payment = $payment;
    }

    /**
     * Execute the job.
     */
    public function handle(PaymentRecordManagementActionInterface $paymentCheckAction): void
    {
        $paymentCheckAction->getTransaction($this->payment);
    }
}
