<?php

namespace App\Services\Implementation;

use App\DTO\Repository\NewsletterRepositoryDTO;
use App\DTO\Service\NewsletterServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Newsletter;
use App\Repositories\Contracts\NewsletterRepositoryInterface;
use App\Services\Contracts\NewsletterServiceInterface;
use App\Traits\DispatchesMediaBlobDeletesTrait;
use App\Validators\NewsletterValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class NewsletterService implements NewsletterServiceInterface
{
    use DispatchesMediaBlobDeletesTrait;

    /** flag do request => coluna cujo blob é apagado. */
    private const REMOVABLE_MEDIA = [
        'remove_media' => 'media_path',
    ];

    private NewsletterRepositoryInterface $newsletterRepository;
    private NewsletterValidator $newsletterValidator;
    public function __construct(NewsletterRepositoryInterface $newsletterRepository, NewsletterValidator $newsletterValidator)
    {
        $this->newsletterRepository = $newsletterRepository;
        $this->newsletterValidator = $newsletterValidator;
    }

    public function list(NewsletterServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->newsletterValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = NewsletterRepositoryDTO::fromArray($dtoService->toArray());
        return $this->newsletterRepository->getNewsletters($dtoRepository);
    }

    public function show(int $id): Newsletter
    {
        return $this->newsletterRepository->getNewsletterById($id);
    }

    public function create(NewsletterServiceDTO $dtoService): Newsletter
    {
        $this->newsletterValidator->validate(CrudRules::CREATE, $dtoService);
        $data = $dtoService->toArray();


        $dtoRepository = NewsletterRepositoryDTO::fromArray($data);
        return $this->newsletterRepository->create($dtoRepository);
    }

    public function update(NewsletterServiceDTO $dtoService, int $id): Newsletter
    {
        $this->newsletterValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $newsletter = $this->newsletterRepository->getNewsletterById($id);
        $data = $this->withoutMediaFlags($dtoService->toUpdateArray(), self::REMOVABLE_MEDIA);

        $updated = $this->newsletterRepository->update(NewsletterRepositoryDTO::fromArray($data), $newsletter);

        // remove_media = true: apagamos o blob no Azure; o webhook (BlobDeleted) zera a coluna.
        $this->dispatchMediaBlobDeletes($newsletter, $dtoService, self::REMOVABLE_MEDIA);

        return $updated;
    }

    public function delete(int $id): void
    {
        $newsletter = $this->newsletterRepository->getNewsletterById($id);
        $this->newsletterRepository->delete($newsletter);
    }

    /**
     * @param int $id
     * @return Newsletter
     * @throws ConflictHttpException
     */
    public function restore(int $id): Newsletter
    {
        $record = $this->newsletterRepository->getNewsletterByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Newsletter $id is not deleted.");
        }

        if ($record->user()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("User of Newsletter $id is deleted. Restore the user first.");
        }

        return $this->newsletterRepository->restore($record);
    }
}
