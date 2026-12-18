<?php

namespace App\Services\Contracts\Payment;

use App\DTO\Response\Payment\PaymentResponseDTO;
use App\DTO\Service\PaymentServiceDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface PaymentQueryServiceInterface
{
    public function list(PaymentServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function showByTransaction(int $id): PaymentResponseDTO;
    public function showByIdempotencyKey(string $idempotency_key): PaymentResponseDTO;

}
