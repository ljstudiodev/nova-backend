<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\NfseRepositoryDTO;
use App\Models\Nfse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

interface NfseRepositoryInterface
{
    public function getNfes(NfseRepositoryDTO $dto): AnonymousResourceCollection|Collection|LengthAwarePaginator;
    public function getNfeByInvoiceId(NfseRepositoryDTO $repositoryDTO): Nfse;
    public function create(NfseRepositoryDTO $dto): void;
    public function update(NfseRepositoryDTO $dto, Nfse $nfe): Nfse;

}
