<?php

namespace App\Services\Contracts\Payment;

use App\DTO\Response\Payment\PaymentResponseDTO;
use App\DTO\Service\PaymentServiceDTO;

interface PaymentOfflineServiceInterface
{
    public function invoice(PaymentServiceDTO $dtoService): PaymentResponseDTO;
    public function pix(PaymentServiceDTO $dtoService): PaymentResponseDTO;
}
