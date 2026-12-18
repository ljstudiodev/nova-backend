<?php

namespace App\Actions\Contracts;

use App\DTO\Response\Payment\PaymentAdjustmentResponseDTO;
use App\DTO\Response\Payment\PaymentCancelResponseDTO;
use App\DTO\Response\Payment\PaymentCaptureResponseDTO;
use App\DTO\Response\Payment\PaymentContinue3DSResponseDTO;
use App\DTO\Response\Payment\PaymentCreateAuthorizeResponseDTO;
use App\DTO\Response\Payment\PaymentInit3DSResponseDTO;
use App\DTO\Response\Payment\PaymentInvoiceResponseDTO;
use App\DTO\Response\Payment\PaymentPixResponseDTO;
use App\DTO\Response\Payment\PaymentValidate3DSResponseDTO;
use App\DTO\Service\Payment\PaymentAdjustmentServiceDTO;
use App\DTO\Service\Payment\PaymentCancelServiceDTO;
use App\DTO\Service\Payment\PaymentCaptureServiceDTO;
use App\DTO\Service\Payment\PaymentContinue3DSServiceDTO;
use App\DTO\Service\Payment\PaymentCreateAuthorizeServiceDTO;
use App\DTO\Service\Payment\PaymentInit3DSServiceDTO;
use App\DTO\Service\Payment\PaymentInvoiceServiceDTO;
use App\DTO\Service\Payment\PaymentPixServiceDTO;
use App\DTO\Service\Payment\PaymentValidate3DSServiceDTO;

use App\DTO\Response\Payment\PaymentCardTokenResponseDTO;
use App\DTO\Service\Payment\PaymentCardTokenServiceDTO;

interface PaymentsActionInterface
{
    public function createAuthorize(PaymentCreateAuthorizeServiceDTO $dto): PaymentCreateAuthorizeResponseDTO;
    public function cancel(PaymentCancelServiceDTO $dto): PaymentCancelResponseDTO;
    public function adjustment(PaymentAdjustmentServiceDTO $dto): PaymentAdjustmentResponseDTO;
    public function capture(PaymentCaptureServiceDTO $dto): PaymentCaptureResponseDTO;
    public function invoice(PaymentInvoiceServiceDTO $dto): PaymentInvoiceResponseDTO;
    public function pix(PaymentPixServiceDTO $dto): PaymentPixResponseDTO;
    public function tokenizeCard(PaymentCardTokenServiceDTO $dto): PaymentCardTokenResponseDTO;
    public function init3DS(PaymentInit3DSServiceDTO $dto): PaymentInit3DSResponseDTO;
    public function continue3DS(PaymentContinue3DSServiceDTO $dto): PaymentContinue3DSResponseDTO;
    public function validate3DS(PaymentValidate3DSServiceDTO $dto): PaymentValidate3DSResponseDTO;
}
