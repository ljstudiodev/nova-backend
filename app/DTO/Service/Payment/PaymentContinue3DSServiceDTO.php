<?php

namespace App\DTO\Service\Payment;

/** Body de POST /dpm/security-gwproxy/v2/enrolments-continue (EnrolmentsContinueDTO). */
readonly class PaymentContinue3DSServiceDTO
{
    public function __construct(
        public ?string $transaction_id,
        public ?string $xid,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            transaction_id: $data['transaction_id'] ?? null,
            xid: $data['xid'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'transaction_id' => $this->transaction_id,
            'xid' => $this->xid,
        ];
    }
}
