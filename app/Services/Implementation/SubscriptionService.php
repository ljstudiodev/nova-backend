<?php

namespace App\Services\Implementation;

use App\DTO\Repository\SubscriptionRepositoryDTO;
use App\DTO\Service\SubscriptionServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Subscription;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Services\Contracts\SubscriptionServiceInterface;
use App\Validators\SubscriptionValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SubscriptionService implements SubscriptionServiceInterface
{
    private SubscriptionRepositoryInterface $subscriptionRepository;
    private SubscriptionValidator $subscriptionValidator;

    public function __construct(SubscriptionRepositoryInterface $subscriptionRepository, SubscriptionValidator $subscriptionValidator){
        $this->subscriptionRepository = $subscriptionRepository;
        $this->subscriptionValidator = $subscriptionValidator;
    }

    /**
     * @param SubscriptionServiceDTO $dtoService
     * @return Collection|LengthAwarePaginator
     */
    public function list(SubscriptionServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->subscriptionValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = SubscriptionRepositoryDTO::fromArray($dtoService->toArray());
        return $this->subscriptionRepository->getSubscriptions($dtoRepository);
    }

    /**
     * @param int $id
     * @return Subscription
     */
    public function show(int $id): Subscription
    {
        return $this->subscriptionRepository->getSubscriptionById($id);
    }

    /**
     * @param SubscriptionServiceDTO $dtoService
     * @return Subscription
     */
    public function create(SubscriptionServiceDTO $dtoService): Subscription
    {
        $this->subscriptionValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = SubscriptionRepositoryDTO::fromArray($dtoService->toArray());
        return $this->subscriptionRepository->create($dtoRepository);
    }

    /**
     * @param SubscriptionServiceDTO $dtoService
     * @param int $id
     * @return Subscription
     */
    public function update(SubscriptionServiceDTO $dtoService, int $id): Subscription
    {
        $this->subscriptionValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $subscription = $this->subscriptionRepository->getSubscriptionById($id);
        $dtoRepository = SubscriptionRepositoryDTO::fromArray($dtoService->toUpdateArray());
        return $this->subscriptionRepository->update($dtoRepository, $subscription);
    }

    /**
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $subscription = $this->subscriptionRepository->getSubscriptionById($id);
        $this->subscriptionRepository->delete($subscription);
    }
}
