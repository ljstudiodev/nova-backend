<?php

namespace App\DTO\Response\Payment;

use App\Enums\Payment\Payment3DSStatus;

/** Retorno de cada passo do 3DS para o front. cavv e eci ficam só no banco. */
readonly class PaymentAuthenticationResponseDTO
{
    public function __construct(
        public int $id,
        public int $payment_id,
        public string $md,
        public Payment3DSStatus $status,
        public ?string $tds_method_content = null,
        public ?string $redirect_html_template = null,
        public ?array $acs_redirect_form = null,
    ){}
}
