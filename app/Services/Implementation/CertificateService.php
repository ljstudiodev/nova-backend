<?php

namespace App\Services\Implementation;

use App\DTO\Repository\CertificateRepositoryDTO;
use App\DTO\Service\CertificateServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\Certificate;
use App\Repositories\Contracts\CertificateRepositoryInterface;
use App\Services\Contracts\CertificateServiceInterface;
use App\Validators\CertificateValidator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CertificateService implements CertificateServiceInterface
{

    private CertificateValidator $certificateValidator;
    private CertificateRepositoryInterface $repository;
    public function __construct(
        CertificateValidator $certificateValidator,
        CertificateRepositoryInterface $repository
    ){
        $this->certificateValidator = $certificateValidator;
        $this->repository = $repository;
    }

    /**
     * @param CertificateServiceDTO $dtoService
     * @return Response
     */
    public function generateCertificate(CertificateServiceDTO $dtoService, int $id): Response
    {
        $this->certificateValidator->validate($dtoService, CrudRules::GET);
        $certificate = $this->repository->getCertificateById($id);
        $view = $certificate->trashed() ? 'certificates.template_legacy' : 'certificates.template';

        $pdf = Pdf::loadView($view, [
            'student'     => $certificate->user,
            'course'      => $certificate->course,
            'created_at'  => Carbon::parse($certificate->created_at)->format('d/m/Y'),
            'instructor'  => $certificate->course->instructor,
            'supervisor'  => $certificate->course->supervisor,
            'tenant'      => $certificate->course->supervisor?->tenant,
        ])
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif',
            ]);

        return $pdf->download("nova_{$certificate->course->name}_{$certificate->user->name}_certificate.pdf");
    }

    /**
     * @param CertificateServiceDTO $dtoService
     * @return Response
     */
    public function generatePublicCertificate(CertificateServiceDTO $dtoService): Response
    {
        $this->certificateValidator->validate($dtoService, CustomRules::GET_PUBLIC_CERTIFICATE);
        $certificate = $this->repository->getCertificateByHash($dtoService->certificate_hash);
        $view = $certificate->trashed() ? 'certificates.template_legacy' : 'certificates.template';

        $pdf = Pdf::loadView($view, [
            'student'     => $certificate->user,
            'course'      => $certificate->course,
            'created_at'  => Carbon::parse($certificate->created_at)->format('d/m/Y'),
            'instructor'  => $certificate->course->instructor,
            'supervisor'  => $certificate->course->supervisor,
            'tenant'      => $certificate->course->supervisor?->tenant,
        ])
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif',
            ]);

        return $pdf->download("nova_{$certificate->course->name}_{$certificate->user->name}_certificate.pdf");
    }

    /**
     * @param CertificateServiceDTO $dtoService
     * @return Collection|LengthAwarePaginator
     */
    public function list(CertificateServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->certificateValidator->validate($dtoService, CrudRules::GET);
        $dtoRepository = CertificateRepositoryDTO::fromArray($dtoService->toArray());

        return $this->repository->getCertificates($dtoRepository);
    }

    /**
     * @param int $id
     * @return Certificate
     */
    public function show(int $id): Certificate
    {
        return $this->repository->getCertificateById($id);
    }

    /**
     * @param CertificateServiceDTO $dtoService
     * @return Certificate
     */
    public function create(CertificateServiceDTO $dtoService): Certificate
    {
        $this->certificateValidator->validate($dtoService, CrudRules::CREATE);
        $dtoRepository = CertificateRepositoryDTO::fromArray($dtoService->toArray());

        return $this->repository->create($dtoRepository);
    }

    /**
     * @param CertificateServiceDTO $dtoService
     * @param int $id
     * @return Certificate
     */
    public function update(CertificateServiceDTO $dtoService, int $id): Certificate
    {
        $this->certificateValidator->validate($dtoService, CrudRules::UPDATE, $id);
        $dtoRepository = CertificateRepositoryDTO::fromArray($dtoService->toUpdateArray());

        $certificate = $this->repository->getCertificateById($id);

        if ($certificate->trashed()){
            throw new ConflictHttpException("Certificate $id is already deleted.");
        }

        return $this->repository->update($dtoRepository, $certificate);
    }

    /**
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $certificate = $this->repository->getCertificateById($id);

        if ($certificate->trashed()){
            throw new ConflictHttpException("Certificate $id is already deleted.");
        }

        $this->repository->delete($certificate);
    }

    /**
     * @param int $id
     * @return Certificate
     * @throws ConflictHttpException
     */
    public function restore(int $id): Certificate
    {
        $record = $this->repository->getCertificateById($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Certificate $id is not deleted.");
        }

        return $this->repository->restore($record);
    }
}
