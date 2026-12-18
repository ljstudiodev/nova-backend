<?php

namespace App\Services\Implementation\Payment;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\DTO\Response\Payment\PaymentResponseDTO;
use App\DTO\Service\PaymentServiceDTO;
use App\Enums\Payment\PaymentApiRequest;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\RulesToValidators\CrudRules;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Contracts\Payment\PaymentQueryServiceInterface;
use App\Validators\Payment\PaymentValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentQueryService implements PaymentQueryServiceInterface
{
    private PaymentValidator $paymentValidator;
    private PaymentRepositoryInterface $paymentRepository;
    private PaymentRecordManagementActionInterface $paymentRecordManagementAction;

    public function __construct(
        PaymentValidator $paymentValidator,
        PaymentRepositoryInterface $paymentRepository,
        PaymentRecordManagementActionInterface $paymentRecordManagementAction,
    ){
        $this->paymentValidator = $paymentValidator;
        $this->paymentRepository = $paymentRepository;
        $this->paymentRecordManagementAction = $paymentRecordManagementAction;
    }

    /**
     * @param PaymentServiceDTO $dtoService
     * @return Collection|LengthAwarePaginator
     */
    public function list(PaymentServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->paymentValidator->validate(CrudRules::GET, $dtoService);

        $dtoRepository = PaymentRepositoryDTO::fromArray([
            'transaction_id' => $dtoService->transaction_id,
            'payment_method' => $dtoService->payment_method,
            'status' => $dtoService->payment_status,
            'value_paid' => $dtoService->value_paid,
            'user_id' => $dtoService->user_id,
            'course_id' => $dtoService->course_id,
            'perPage' => $dtoService->perPage,
            'orderColumn' => $dtoService->orderColumn,
            'orderDirection' => $dtoService->orderDirection,
            'created_at' => $dtoService->created_at,
            'updated_at' => $dtoService->updated_at,
        ]);

        return $this->paymentRepository->getPayments($dtoRepository);
    }

    /**
     * @param int $id
     * @return PaymentResponseDTO
     */
    public function showByTransaction(int $id): PaymentResponseDTO
    {
        $payment = $this->paymentRepository->getPaymentById($id);
        $dtoResponse = $this->paymentRecordManagementAction->getTransaction($payment);

        // value_paid é o que foi cobrado neste pagamento, não o preço atual do curso
        return PaymentResponseDTO::fromArray([
            'id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'api_request' => PaymentApiRequest::CHECK_PAYMENT,
            'name' => $payment->user->name,
            'doc' => preg_replace('/\D/', '', (string) $payment->user->user_doc),
            'value_paid' => $payment->value_paid,
            'card_brand' => PaymentCardBrand::tryFrom($dtoResponse->card_brand ?? ''),
            'card_last_digits' => null,
            'installments' => $dtoResponse->number_installments !== null ? (string) $dtoResponse->number_installments : null,
            'gateway_raw_response' => $dtoResponse->toArray(),
        ]);
    }

    /**
     * @param string $idempotency_key
     * @return PaymentResponseDTO
     */
    public function showByIdempotencyKey(string $idempotency_key): PaymentResponseDTO
    {
        // a Getnet exige o payment_id no caminho, então o pagamento é buscado antes da consulta
        $payment = $this->paymentRepository->getPaymentByIdempotencyKey($idempotency_key);
        $dtoResponse = $this->paymentRecordManagementAction->getTransactionByIdempotencyKey($payment, $idempotency_key);

        // value_paid é o que foi cobrado neste pagamento; o histórico não traz bandeira nem parcelas
        return PaymentResponseDTO::fromArray([
            'id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'api_request' => PaymentApiRequest::CHECK_PAYMENT,
            'name' => $payment->user->name,
            'doc' => preg_replace('/\D/', '', (string) $payment->user->user_doc),
            'value_paid' => $payment->value_paid,
            'gateway_raw_response' => $dtoResponse->toArray(),
        ]);
    }

}
