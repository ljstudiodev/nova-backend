<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\Enums\Payment\PaymentStatus;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentRepository implements PaymentRepositoryInterface
{
    private Payment $paymentModel;
    private const RELATIONS = ['user', 'course'];
    public function __construct(Payment $paymentModel){
        $this->paymentModel = $paymentModel;
    }

    public function getPayments(PaymentRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->paymentModel
            // roles: o resource consulta a policy de cada usuário para liberar os dados de contato
            ->with([...self::RELATIONS, 'user.roles'])
            ->when($dto->transaction_id, function ($query) use ($dto) {
                $query->where('transaction_id', $dto->transaction_id);
            })
            ->when($dto->status, function ($query) use ($dto) {
                if (is_array($dto->status)){
                    $query->whereIn('status', $dto->status);
                } else {
                    $query->where('status', $dto->status);
                }
            })
            ->when($dto->payment_method, function ($query) use ($dto) {
                if (is_array($dto->payment_method)){
                    $query->whereIn('payment_method', $dto->payment_method);
                } else {
                    $query->where('payment_method', $dto->payment_method);
                }
            })
            ->when($dto->value_paid, function ($query) use ($dto) {
                if (is_array($dto->value_paid)){
                    $query->whereBetween('value_paid', $dto->value_paid);
                } else {
                    $query->where('value_paid', $dto->value_paid);
                }
            })
            ->when($dto->course_id, function ($query) use ($dto) {
                if (is_array($dto->course_id)){
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->when($dto->user_id, function ($query) use ($dto) {
                if (is_array($dto->user_id)){
                    $query->whereIn('user_id', $dto->user_id);
                } else {
                    $query->where('user_id', $dto->user_id);
                }
            })
            ->when($dto->created_at, function ($query) use ($dto) {
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto) {
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection?->value ?? 'asc');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getPaymentById(int $id): Payment
    {
        return $this->paymentModel->findOrFail($id);
    }

    public function getPaymentByTransactionId(string $transactionId): ?Payment
    {
        return $this->paymentModel->where('transaction_id', $transactionId)->first();
    }

    public function lockPayment(Payment $payment): Payment
    {
        $current = $this->paymentModel->newQuery()->lockForUpdate()->findOrFail($payment->id);

        return $payment->setRawAttributes($current->getAttributes(), true);
    }

    public function getPaymentByIdempotencyKey(string $idempotencyKey): Payment
    {
        return $this->paymentModel
            ->where('key_create_authorization', $idempotencyKey)
            ->orWhere('key_cancel', $idempotencyKey)
            ->orWhere('key_invoice', $idempotencyKey)
            ->firstOrFail();
    }

    /** O update() ignora nulos, então limpar a chave precisa de um método próprio. */
    public function clearCancelKey(Payment $payment): void
    {
        $payment->key_cancel = null;
        $payment->save();
    }

    public function getPendingPaymentByUserAndCourse(int $user_id, int $course_id): ?Payment
    {
        return $this->paymentModel
            ->with(self::RELATIONS)
            ->where('user_id', $user_id)
            ->where('course_id', $course_id)
            // AUTHORIZED ainda pode ser capturado e REGISTERED é boleto em aberto: ambos são cobrança em aberto
            ->whereIn('status', [PaymentStatus::PENDING, PaymentStatus::AUTHORIZED, PaymentStatus::REGISTERED])
            ->first();
    }

    public function create(PaymentRepositoryDTO $dto): Payment
    {
        return $this->paymentModel->create($dto->toArray())->load(self::RELATIONS);
    }

    public function update(Payment $payment, PaymentRepositoryDTO $dto): Payment
    {
        $data = $dto->toArray();
        foreach ($data as $dbColumn => $dbValue){
            $payment->{$dbColumn} = $dbValue ?? $payment->{$dbColumn};
        }
        $payment->save();
        return $payment->load(self::RELATIONS);
    }
}
