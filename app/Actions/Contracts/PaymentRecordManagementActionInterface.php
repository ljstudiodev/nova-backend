<?php

namespace App\Actions\Contracts;

use App\DTO\Response\Payment\PaymentGetByIdempotentKeyResponseDTO;
use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use App\Enums\Payment\PaymentStatus;
use App\Models\Payment;

interface PaymentRecordManagementActionInterface
{
    public function getTransaction(Payment $payment): PaymentGetTransactionResponseDTO;

    /** Grava o novo status e aplica os efeitos: matrícula e nota quando pago, revogação quando estornado. */
    public function applyStatus(Payment $payment, PaymentStatus $status, ?int $valuePaid = null): void;

    public function getTransactionByIdempotencyKey(Payment $payment, string $idempotencyKey): PaymentGetByIdempotentKeyResponseDTO;
}
