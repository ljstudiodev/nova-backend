<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\PaymentAuthenticationRepositoryDTO;
use App\Models\PaymentAuthentication;
use App\Repositories\Contracts\PaymentAuthenticationRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentAuthenticationRepository implements PaymentAuthenticationRepositoryInterface
{
    private PaymentAuthentication $model;
    public function __construct(PaymentAuthentication $model)
    {
        $this->model = $model;
    }

    private const RELATIONS = ['payment'];

    public function list(PaymentAuthenticationRepositoryDTO $dto): Collection|LengthAwarePaginator
    {
        $query = $this->model
            ->with(self::RELATIONS)
            ->when($dto->payment_id, function ($query) use ($dto) {
                if (is_array($dto->payment_id)){
                    $query->whereIn('payment_id', $dto->payment_id);
                } else {
                    $query->where('payment_id', $dto->payment_id);
                }
            })
            ->when($dto->md, function ($query) use ($dto) {
                $query->where('md', $dto->md);
            })
            ->when($dto->transaction_id, function ($query) use ($dto) {
                $query->where('transaction_id', $dto->transaction_id);
            })
            ->when($dto->tx_id, function ($query) use ($dto) {
                $query->where('tx_id', $dto->tx_id);
            })
            ->when($dto->xid, function ($query) use ($dto) {
                $query->where('xid', $dto->xid);
            })
            ->when($dto->protocol, function ($query) use ($dto) {
                $query->where('protocol', $dto->protocol);
            })
            ->when($dto->status, function ($query) use ($dto) {
                if (is_array($dto->status)){
                    $query->whereIn('status', $dto->status);
                } else {
                    $query->where('status', $dto->status);
                }
            })
            ->when($dto->eci, function ($query) use ($dto) {
                $query->where('eci', $dto->eci);
            })
            ->when($dto->ds_trans_id, function ($query) use ($dto) {
                $query->where('ds_trans_id', $dto->ds_trans_id);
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

    public function show(int $id): PaymentAuthentication
    {
        return $this->model->with(self::RELATIONS)->findOrFail($id);
    }

    public function create(PaymentAuthenticationRepositoryDTO $dto): PaymentAuthentication
    {
        return $this->model->create($dto->toArray())->load(self::RELATIONS);
    }

    /** Ignora nulos, para um passo do 3DS não apagar o que o anterior gravou. */
    public function update(PaymentAuthenticationRepositoryDTO $dto, PaymentAuthentication $paymentAuthentication): PaymentAuthentication
    {
        foreach ($dto->toArray() as $dbColumn => $dbValue){
            $paymentAuthentication->{$dbColumn} = $dbValue ?? $paymentAuthentication->{$dbColumn};
        }
        $paymentAuthentication->save();
        return $paymentAuthentication->load(self::RELATIONS);
    }

    public function delete(PaymentAuthentication $paymentAuthentication): void
    {
        $paymentAuthentication->delete();
    }
}
