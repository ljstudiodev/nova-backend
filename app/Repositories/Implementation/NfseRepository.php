<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\NfseRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Nfse;
use App\Repositories\Contracts\NfseRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

class NfseRepository implements NfseRepositoryInterface
{
    private Nfse $nfeModel;
    private const RELATIONS = ['payment'];
    public function __construct(Nfse $nfe)
    {
        $this->nfeModel = $nfe;
    }

    public function getNfes(NfseRepositoryDTO $dto): AnonymousResourceCollection|Collection|LengthAwarePaginator
    {
        $query = $this->nfeModel
            ->with(self::RELATIONS)
            ->when($dto->invoice_id, function ($query) use ($dto) {
                if(is_array($dto->invoice_id)) {
                    $query->whereIn('invoice_id', $dto->invoice_id);
                } else {
                    $query->where('invoice_id', $dto->invoice_id);
                }
            })
            ->when($dto->payment_id, function ($query) use ($dto) {
                if(is_array($dto->payment_id)) {
                    $query->whereIn('payment_id', $dto->payment_id);
                } else {
                    $query->where('payment_id', $dto->payment_id);
                }
            })
            ->when($dto->status, function ($query) use ($dto) {
                if (is_array($dto->status)) {
                    $query->whereIn('status', $dto->status);
                } else {
                    $query->where('status', $dto->status);
                }
            })
            ->when($dto->user_id, function ($query) use ($dto) {
                $query->whereHas('payment', function ($paymentQuery) use ($dto) {
                    $paymentQuery->where('user_id', $dto->user_id);
                });
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection ?? OrderDirection::ASC->value);

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getNfeByInvoiceId(NfseRepositoryDTO $repositoryDTO): Nfse
    {
        return $this->nfeModel
            ->with(self::RELATIONS)
            ->where('invoice_id', $repositoryDTO->invoice_id)
            ->firstOrFail();
    }

    public function create(NfseRepositoryDTO $dto): void
    {
        $this->nfeModel->create($dto->toArray());
    }

    public function update(NfseRepositoryDTO $dto, Nfse $nfe): Nfse
    {
        foreach ($dto->toArray() as $dbColumn => $dbValue){
            if (!in_array($dbColumn, $nfe->getFillable(), true)) {
                continue;
            }

            $nfe->{$dbColumn} = $dbValue ?? $nfe->{$dbColumn};
        }

        $nfe->save();
        return $nfe->load(self::RELATIONS);
    }
}
