<?php

namespace App\Actions\Implementation;

use App\Actions\Contracts\CreateCertificateActionInterface;
use App\DTO\Service\CertificateServiceDTO;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Contracts\CertificateServiceInterface;
use Carbon\Carbon;

class CreateCertificateAction implements CreateCertificateActionInterface
{
    private CertificateServiceInterface $certificateService;
    private UserRepositoryInterface $userRepository;
    public function __construct(CertificateServiceInterface $certificateService, UserRepositoryInterface $userRepository)
    {
        $this->certificateService = $certificateService;
        $this->userRepository = $userRepository;
    }

    public function execute(array $courseIds, int $userId): void{
        $user = $this->userRepository->getUserById($userId);

        foreach ($courseIds as $course_id) {
            $dto = CertificateServiceDTO::fromArray([
                'course_id' => $course_id,
                'user_id' => $userId,
            ]);
            $course = $this->userRepository->getUserCoursesByCourseId($user, $dto->course_id)->first();
            $certificate = $this->certificateService->list($dto)->first();

            if (!$certificate && $course){
                $data = $dto->toArray();
                $data['due_date'] = $course->certificate_validity_months
                    ? Carbon::now()->addMonthsNoOverflow($course->certificate_validity_months)->format('Y-m-d H:i:s')
                    : null;

                $this->certificateService->create(CertificateServiceDTO::fromArray($data));
            }
        }
    }
}
