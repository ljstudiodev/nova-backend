<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\CertificateRepositoryDTO;
use App\Models\Certificate;
use App\Repositories\Contracts\CertificateRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class CertificateRepository implements CertificateRepositoryInterface
{
    private Certificate $model;
    private const RELATIONS = ['user.roles', 'course'];
    public function __construct(Certificate $model)
    {
        $this->model = $model;
    }

    public function getCertificates(CertificateRepositoryDTO $dto): Collection|LengthAwarePaginator
    {
        $query = $this->model
            ->with(self::RELATIONS)
            ->when($dto->is_active === false, function ($query) {
                $query->onlyTrashed();
            })
            ->when($dto->user_id, function ($query) use ($dto) {
                if (is_array($dto->user_id)) {
                    $query->whereIn('user_id', $dto->user_id);
                } else {
                    $query->where('user_id', $dto->user_id);
                }
            })
            ->when($dto->course_id, function ($query) use ($dto) {
                if (is_array($dto->course_id)) {
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->when($dto->supervisor_id, function ($query) use ($dto) {
                $query->whereHas('course', function ($query) use ($dto) {
                    $query->where('supervisor_id', $dto->supervisor_id);
                });
            })
            ->when($dto->due_date, function ($query) use ($dto) {
                $query->whereDate('due_date', '<', $dto->due_date);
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

    public function getCertificateById(int $id): Certificate
    {
        return $this->model->withTrashed()->findOrFail($id);
    }

    public function getCertificateByHash(string $hash): Certificate
    {
        return $this->model->withTrashed()->where('certificate_hash', $hash)->first();
    }

    public function create(CertificateRepositoryDTO $dto): Certificate
    {
        $data = $dto->toArray();
        $data['certificate_hash'] = Str::orderedUuid()->toString();
        return $this->model->create($data)->load(self::RELATIONS);
    }

    public function update(CertificateRepositoryDTO $dto, Certificate $certificate): Certificate
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $certificate->{$dbColumn} = $dbValue;
        }
        $certificate->save();
        return $certificate->load(self::RELATIONS);
    }

    public function delete(Certificate $certificate): void
    {
        $certificate->delete();
    }

    /**
     * @param Certificate $record
     * @return Certificate
     */
    public function restore(Certificate $record): Certificate
    {
        $record->restore();

        return $this->getCertificateById($record->id);
    }
}
