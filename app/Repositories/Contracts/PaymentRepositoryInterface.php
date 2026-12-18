<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface PaymentRepositoryInterface
{
    public function getPayments(PaymentRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getPaymentById(int $id): Payment;
    public function getPaymentByIdempotencyKey(string $idempotencyKey): Payment;
    public function getPaymentByTransactionId(string $transactionId): ?Payment;
    /** Trava a linha até o fim da transação e atualiza o model com o que está no banco. */
    public function lockPayment(Payment $payment): Payment;
    public function getPendingPaymentByUserAndCourse(int $user_id, int $course_id): ?Payment;
    public function create(PaymentRepositoryDTO $dto): Payment;
    public function update(Payment $payment, PaymentRepositoryDTO $dto): Payment;
    public function clearCancelKey(Payment $payment): void;
}
