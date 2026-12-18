<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\SubscriptionRepositoryDTO;
use App\Models\Subscription;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SubscriptionRepository implements SubscriptionRepositoryInterface
{
    private Subscription $subscriptionModel;
    private const RELATIONS = ['subscriber.roles', 'publisher.roles'];
    public function __construct(Subscription $subscriptionModel)
    {
        $this->subscriptionModel = $subscriptionModel;
    }

    /**
     * @param SubscriptionRepositoryDTO $dto
     * @return LengthAwarePaginator|Collection
     */
    public function getSubscriptions(SubscriptionRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->subscriptionModel
            ->with(self::RELATIONS)
            ->when($dto->subscriber_id, function ($query) use ($dto) {
                if (is_array($dto->subscriber_id)) {
                    $query->whereIn('subscriber_id', $dto->subscriber_id);
                } else {
                    $query->where('subscriber_id', $dto->subscriber_id);
                }
            })
            ->when($dto->publisher_id, function ($query) use ($dto) {
                if (is_array($dto->publisher_id)) {
                    $query->whereIn('publisher_id', $dto->publisher_id);
                } else {
                    $query->where('publisher_id', $dto->publisher_id);
                }
            })
            ->when($dto->reason, function ($query) use ($dto) {
                if (is_array($dto->reason)){
                    $query->whereIn('reason', $dto->reason);
                } else {
                    $query->where('reason', $dto->reason);
                }
            })
            ->when($dto->created_at, function ($query) use ($dto) {
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto) {
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection?->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    /**
     * @param int $id
     * @return Subscription
     */
    public function getSubscriptionById(int $id): Subscription
    {
        return $this->subscriptionModel
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    /**
     * @param SubscriptionRepositoryDTO $dto
     * @return Subscription
     */
    public function create(SubscriptionRepositoryDTO $dto): Subscription
    {
        return $this->subscriptionModel->create($dto->toArray())->load(self::RELATIONS);
    }

    /**
     * @param SubscriptionRepositoryDTO $dto
     * @param Subscription $subscription
     * @return Subscription
     */
    public function update(SubscriptionRepositoryDTO $dto, Subscription $subscription): Subscription
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $subscription->{$dbColumn} = $dbValue;
        }
        $subscription->save();
        return $subscription->load(self::RELATIONS);

    }

    /**
     * @param Subscription $subscription
     * @return void
     */
    public function delete(Subscription $subscription): void
    {
        $subscription->delete();
    }
}
