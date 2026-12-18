<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\PaymentAuthenticationRepositoryDTO;
use App\Models\PaymentAuthentication;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface PaymentAuthenticationRepositoryInterface
{
    public function list(PaymentAuthenticationRepositoryDTO $dto): Collection|LengthAwarePaginator;
    public function show(int $id): PaymentAuthentication;
    public function create(PaymentAuthenticationRepositoryDTO $dto): PaymentAuthentication;
    public function update(PaymentAuthenticationRepositoryDTO $dto, PaymentAuthentication $paymentAuthentication): PaymentAuthentication;
    public function delete(PaymentAuthentication $paymentAuthentication): void;
}
