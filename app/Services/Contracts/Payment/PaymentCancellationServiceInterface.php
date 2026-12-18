<?php

namespace App\Services\Contracts\Payment;

use App\Models\Payment;

interface PaymentCancellationServiceInterface
{
    public function cancel(int $id): Payment;
}
