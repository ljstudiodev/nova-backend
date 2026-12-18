<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\SubscriptionRepositoryDTO;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface SubscriptionRepositoryInterface
{
    public function getSubscriptions(SubscriptionRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getSubscriptionById(int $id): Subscription;
    public function create(SubscriptionRepositoryDTO $dto): Subscription;
    public function update(SubscriptionRepositoryDTO $dto, Subscription $subscription): Subscription;
    public function delete(Subscription $subscription): void;
}
