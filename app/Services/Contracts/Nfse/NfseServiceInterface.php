<?php

namespace App\Services\Contracts\Nfse;

use App\DTO\Response\Nfe\NfseCheckResponseDTO;
use App\DTO\Service\Nfse\NfseServiceDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

interface NfseServiceInterface
{
    public function list(NfseServiceDTO $dtoService): AnonymousResourceCollection|Collection;
    public function show(NfseServiceDTO $dtoService): NfseCheckResponseDTO;
    public function cancel(NfseServiceDTO $dtoService): void;
    public function queue(NfseServiceDTO $dtoService): void;
}
