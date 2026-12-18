<?php

namespace Tests\Unit\Enums;

use App\Enums\Payment\PaymentStatus;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PaymentStatusTest extends TestCase
{
    #[Test]
    public function it_lists_every_case_in_to_array()
    {
        $this->assertSame(array_column(PaymentStatus::cases(), 'value'), PaymentStatus::toArray());
    }

    #[Test]
    public function it_exposes_the_documented_lists_per_operation()
    {
        $this->assertSame(['AUTHORIZED', 'APPROVED', 'CAPTURED', 'DENIED', 'ERROR'], PaymentStatus::statusAuthCapture());
        $this->assertSame(['CANCELED', 'REFUNDED', 'DENIED', 'ERROR'], PaymentStatus::statusCancel());
        $this->assertSame(['PENDING', 'APPROVED', 'DENIED', 'ERROR'], PaymentStatus::statusPix());
        $this->assertSame(['REGISTERED', 'CANCELED', 'PAID', 'ERROR'], PaymentStatus::statusBoleto());
    }
}
