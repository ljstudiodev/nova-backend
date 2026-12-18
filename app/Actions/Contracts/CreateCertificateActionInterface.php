<?php

namespace App\Actions\Contracts;

use App\DTO\Service\CertificateServiceDTO;

interface CreateCertificateActionInterface
{
    public function execute(array $courseIds, int $userId): void;
}
