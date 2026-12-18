<?php

namespace App\Actions\Contracts;

use App\DTO\Service\Payment\PaymentAuthServiceDTO;

interface PaymentAuthActionInterface
{
    public function authenticationToken(PaymentAuthServiceDTO $dto): string;
}
