<?php

namespace App\Services\Implementation\Nfse;

use App\Actions\Implementation\NfeActions\NfseCancelApiAction;
use App\Actions\Implementation\NfeActions\NfseCheckApiAction;
use App\Actions\Implementation\NfeActions\NfseCreateApiAction;
use App\DTO\Repository\NfseRepositoryDTO;
use App\DTO\Response\Nfe\NfseCheckResponseDTO;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Repositories\Contracts\NfseRepositoryInterface;
use App\Services\Contracts\Nfse\NfseServiceInterface;
use App\Validators\Nfe\NfseValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NfseService implements NfseServiceInterface
{
    private NfseValidator $nfeValidator;
    private NfseRepositoryInterface $repository;
    public function __construct(NfseRepositoryInterface $repository, NfseValidator $nfeValidator){
        $this->repository = $repository;
        $this->nfeValidator = $nfeValidator;
    }

    public function list(NfseServiceDTO $dtoService): AnonymousResourceCollection|Collection
    {
        $this->nfeValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = NfseRepositoryDTO::fromArray($dtoService->toArray());
        return $this->repository->getNfes($dtoRepository);
    }

    public function show(NfseServiceDTO $dtoService): NfseCheckResponseDTO
    {
        $this->nfeValidator->validate(CrudRules::GET_ONE, $dtoService);
        return app(NfseCheckApiAction::class)->execute($dtoService);
    }

    public function cancel(NfseServiceDTO $dtoService): void
    {
        $this->nfeValidator->validate(CrudRules::GET_ONE, $dtoService);
        app(NfseCancelApiAction::class)->execute($dtoService);
    }

    public function queue(NfseServiceDTO $dtoService): void
    {
        $this->nfeValidator->validate(CrudRules::CREATE, $dtoService);
        $response = app(NfseCreateApiAction::class)->execute($dtoService);

        $dtoRepository = NfseRepositoryDTO::fromArray([
            'invoice_id' => $response->invoice_id,
            'payment_id' => $dtoService->payment_id,
            'status' => $response->status
        ]);

        $this->repository->create($dtoRepository);
    }
}
