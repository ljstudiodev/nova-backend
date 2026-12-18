<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\CertificateRepositoryDTO;
use App\Models\Certificate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CertificateRepositoryInterface
{
    public function getCertificates(CertificateRepositoryDTO $dto): Collection|LengthAwarePaginator;
    public function getCertificateById(int $id): Certificate;
    public function getCertificateByHash(string $hash): Certificate;
    public function create(CertificateRepositoryDTO $dto): Certificate;
    public function update(CertificateRepositoryDTO $dto, Certificate $certificate): Certificate;
    public function delete(Certificate $certificate): void;
    public function restore(Certificate $record): Certificate;
}
