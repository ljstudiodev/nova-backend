<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\NewsletterRepositoryDTO;
use App\Models\Newsletter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface NewsletterRepositoryInterface
{
    public function getNewsletters(NewsletterRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getNewsletterById(int $id): Newsletter;
    public function create(NewsletterRepositoryDTO $dto): Newsletter;
    public function update(NewsletterRepositoryDTO $dto, Newsletter $newsletter): Newsletter;
    public function delete(Newsletter $newsletter): void;
    public function getNewsletterByIdWithTrashed(int $id): Newsletter;
    public function restore(Newsletter $record): Newsletter;
}
