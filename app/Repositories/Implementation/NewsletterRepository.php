<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\NewsletterRepositoryDTO;
use App\Enums\RoleNames;
use App\Models\Newsletter;
use App\Repositories\Contracts\NewsletterRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class NewsletterRepository implements NewsletterRepositoryInterface
{
    private Newsletter $newsletterModel;
    private const RELATIONS = ['user.roles'];
    public function __construct(Newsletter $newsletterModel)
    {
        $this->newsletterModel = $newsletterModel;
    }

    public function getNewsletters(NewsletterRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->newsletterModel
            ->with(self::RELATIONS)
            ->when($dto->role, function ($query) use ($dto) {
                match ($dto->role){
                    RoleNames::STUDENT->value => $query
                        ->where('is_active', true)
                        ->whereHas('user.subscriptionsPublisher', function ($query) use($dto){
                            $query->where('subscriptions.subscriber_id', $dto->subscriber_id);
                        }),
                    RoleNames::MANAGER->value => $query->where(function ($query) use ($dto){
                        $query->when($dto->user_id, function ($query) use ($dto) {
                            is_array($dto->user_id)
                                ? $query->whereIn('user_id', $dto->user_id)
                                : $query->where('user_id', $dto->user_id);
                        });
                        $query->where(function ($query) use ($dto){
                            $query->whereHas('user', function ($query) use ($dto) {
                                $query->where('users.customer_id', $dto->customer_id);
                            });
                            $query->orWhere(function ($query) use ($dto) {
                                $query
                                    ->where('is_active', true)
                                    ->whereHas('user.subscriptionsPublisher', function ($query) use($dto){
                                        $query->where('subscriptions.subscriber_id', $dto->subscriber_id);
                                    });
                            });
                        });
                        $query->when($dto->is_active !== null, function ($query) use ($dto) {
                            $query->where('is_active', $dto->is_active);
                        });
                    }),
                    RoleNames::TRAINER->value => $query->where(function ($query) use ($dto){
                        $query->where(function ($query) use ($dto){
                            $query->where('user_id', $dto->user_id);
                            $query->orWhere(function ($query) use ($dto) {
                                $query
                                    ->where('is_active', true)
                                    ->whereHas('user.subscriptionsPublisher', function ($query) use($dto){
                                        $query->where('subscriptions.subscriber_id', $dto->subscriber_id);
                                    });
                            });
                        });
                        $query->when($dto->is_active !== null, function ($query) use ($dto) {
                            $query->where('is_active', $dto->is_active);
                        });
                    }),
                    RoleNames::DIRECTOR->value =>$query->where(function ($query) use ($dto){
                        $query->when($dto->user_id, function ($query) use ($dto) {
                            is_array($dto->user_id)
                                ? $query->whereIn('user_id', $dto->user_id)
                                : $query->where('user_id', $dto->user_id);
                        });
                        $query->where(function ($query) use ($dto){
                            $query->whereHas('user', function ($query) use ($dto) {
                                $query->where('users.tenant_id', $dto->tenant_id);
                            });
                            $query->orWhere(function ($query) use ($dto) {
                                $query
                                    ->where('is_active', true)
                                    ->whereHas('user.subscriptionsPublisher', function ($query) use($dto){
                                        $query->where('subscriptions.subscriber_id', $dto->subscriber_id);
                                    });
                            });
                        });
                        $query->when($dto->is_active !== null, function ($query) use ($dto) {
                            $query->where('is_active', $dto->is_active);
                        });
                    }),
                    RoleNames::DEVELOPER->value, RoleNames::ADMIN->value => $query->where(function ($query) use ($dto){
                        $query->when($dto->is_active !== null, function ($query) use ($dto) {
                            $query->where('is_active', $dto->is_active);
                        });
                        $query->when($dto->user_id, function ($query) use ($dto) {
                            if (is_array($dto->user_id)) {
                                $query->whereIn('user_id', $dto->user_id);
                            } else {
                                $query->where('user_id', $dto->user_id);
                            }
                        });
                        $query->when($dto->customer_id, function ($query) use ($dto) {
                            $query->whereHas('user', function ($query) use ($dto) {
                                $query->where('users.customer_id', $dto->customer_id);
                            });
                        });
                        $query->when($dto->tenant_id, function ($query) use ($dto) {
                            $query->whereHas('user', function ($query) use ($dto) {
                                $query->where('users.tenant_id', $dto->tenant_id);
                            });
                        });
                    })
                };
            })
            ->when($dto->title, function ($query) use ($dto) {
                $query->where('title', 'LIKE', "%$dto->title%");
            })
            ->when($dto->content, function ($query) use ($dto) {
                $query->where('content', 'LIKE', "%$dto->content%");
            })
            ->when($dto->created_at, function ($query) use ($dto) {
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto) {
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'asc');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getNewsletterById(int $id): Newsletter
    {
        return $this->newsletterModel
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function create(NewsletterRepositoryDTO $dto): Newsletter
    {
        return $this->newsletterModel->create($dto->toArray())->load(self::RELATIONS);
    }

    public function update(NewsletterRepositoryDTO $dto, Newsletter $newsletter): Newsletter
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $newsletter->{$dbColumn} = $dbValue;
        }

        $newsletter->save();
        return $newsletter->load(self::RELATIONS);
    }

    public function delete(Newsletter $newsletter): void
    {
        $newsletter->delete();
    }

    /**
     * @param int $id
     * @return Newsletter
     */
    public function getNewsletterByIdWithTrashed(int $id): Newsletter
    {
        return $this->newsletterModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param Newsletter $record
     * @return Newsletter
     */
    public function restore(Newsletter $record): Newsletter
    {
        $record->restore();

        return $this->getNewsletterById($record->id);
    }
}
