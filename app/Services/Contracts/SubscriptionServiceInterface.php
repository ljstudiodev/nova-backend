<?php

namespace App\Services\Contracts;

use App\DTO\Service\SubscriptionServiceDTO;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface SubscriptionServiceInterface
{
    public function list(SubscriptionServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): Subscription;
    public function create(SubscriptionServiceDTO $dtoService): Subscription;
    public function update(SubscriptionServiceDTO $dtoService, int $id): Subscription;
    public function delete(int $id): void;
}
