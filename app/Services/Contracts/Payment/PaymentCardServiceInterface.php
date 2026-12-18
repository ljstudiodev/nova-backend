<?php

namespace App\Services\Contracts\Payment;

use App\DTO\Response\Payment\PaymentResponseDTO;
use App\DTO\Service\PaymentServiceDTO;

interface PaymentCardServiceInterface
{
    public function createAuthorization(PaymentServiceDTO $dtoService): PaymentResponseDTO;
    public function adjustment(PaymentServiceDTO $dtoService, int $id): PaymentResponseDTO;
    public function capture(PaymentServiceDTO $dtoService, int $id): PaymentResponseDTO;

}
