<?php

namespace App\Services\Contracts;

use App\DTO\Service\CertificateServiceDTO;
use App\Models\Certificate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;

interface CertificateServiceInterface
{
    public function generateCertificate(CertificateServiceDTO $dtoService, int $id): Response;
    public function generatePublicCertificate(CertificateServiceDTO $dtoService): Response;
    public function list(CertificateServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): Certificate;
    public function create(CertificateServiceDTO $dtoService): Certificate;
    public function update(CertificateServiceDTO $dtoService, int $id): Certificate;
    public function delete(int $id): void;
    public function restore(int $id): Certificate;
}
