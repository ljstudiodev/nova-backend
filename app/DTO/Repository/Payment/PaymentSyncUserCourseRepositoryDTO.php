<?php

namespace App\DTO\Repository\Payment;

readonly class PaymentSyncUserCourseRepositoryDTO
{
    public function __construct(
        public int $payment_id,
        public int $user_id,
        public int $course_id,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            payment_id: $data['payment_id'],
            user_id: $data['user_id'],
            course_id: $data['course_id'],
        );
    }

    public function toArray(): array{
        return [
            'payment_id' => $this->payment_id,
            'user_id' => $this->user_id,
            'course_id' => $this->course_id,
        ];
    }
}
