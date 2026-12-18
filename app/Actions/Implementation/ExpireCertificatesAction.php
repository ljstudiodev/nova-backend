<?php

namespace App\Actions\Implementation;

use App\Actions\Contracts\ExpireCertificatesActionInterface;
use App\DTO\Service\CertificateServiceDTO;
use App\Services\Contracts\CertificateServiceInterface;
use Carbon\Carbon;

class ExpireCertificatesAction implements ExpireCertificatesActionInterface
{
    private CertificateServiceInterface $service;
    public function __construct(CertificateServiceInterface $service){
        $this->service = $service;

    }

    public function execute(): int
    {
        $expiredCertificates = $this->service->list(CertificateServiceDTO::fromArray([
            'due_date' => Carbon::now()->format('Y-m-d'),
            'perPage' => 'all'
        ]));

        $failed = 0;
        foreach ($expiredCertificates as $certificate) {
            try {
                $this->service->delete($certificate->id);
            } catch (\Throwable $exception) {
                report($exception);
                $failed++;
                continue;
            }
        }

        return $failed;
    }
}
