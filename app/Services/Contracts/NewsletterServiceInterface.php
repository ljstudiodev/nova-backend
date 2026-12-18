<?php

namespace App\Services\Contracts;

use App\DTO\Service\NewsletterServiceDTO;
use App\Models\Newsletter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface NewsletterServiceInterface
{
    public function list(NewsletterServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): Newsletter;
    public function create(NewsletterServiceDTO $dtoService): Newsletter;
    public function update(NewsletterServiceDTO $dtoService, int $id): Newsletter;
    public function delete(int $id): void;
    public function restore(int $id): Newsletter;
}
