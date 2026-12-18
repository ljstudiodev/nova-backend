<?php

namespace App\Services\Contracts\Payment;

use App\DTO\Response\Payment\PaymentAuthenticationResponseDTO;
use App\DTO\Service\PaymentAuthenticationServiceDTO;

interface PaymentAuthenticationServiceInterface
{
    public function init3DS(PaymentAuthenticationServiceDTO $dto): PaymentAuthenticationResponseDTO;
    public function continue3DS(PaymentAuthenticationServiceDTO $dto): PaymentAuthenticationResponseDTO;
    public function validate3DS(PaymentAuthenticationServiceDTO $dto): PaymentAuthenticationResponseDTO;
}
