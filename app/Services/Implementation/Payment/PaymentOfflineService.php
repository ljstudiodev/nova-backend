<?php

namespace App\Services\Implementation\Payment;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\Actions\Contracts\PaymentsActionInterface;
use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\DTO\Response\Payment\PaymentResponseDTO;
use App\DTO\Service\Payment\PaymentInvoiceServiceDTO;
use App\DTO\Service\Payment\PaymentPixServiceDTO;
use App\DTO\Service\PaymentServiceDTO;
use App\Enums\Payment\PaymentApiRequest;
use App\Enums\Payment\PaymentCurrency;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RulesToValidators\CrudRules;
use App\Jobs\PaymentCheckStatusJob;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Contracts\Payment\PaymentCancellationServiceInterface;
use App\Services\Contracts\Payment\PaymentOfflineServiceInterface;
use App\Validators\Payment\PaymentValidator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class PaymentOfflineService implements PaymentOfflineServiceInterface
{
    private PaymentValidator $paymentValidator;
    private PaymentRepositoryInterface $paymentRepository;
    private PaymentsActionInterface $paymentsAction;
    private PaymentRecordManagementActionInterface $paymentRecordManagementAction;
    private PaymentCancellationServiceInterface $paymentCancellationService;
    private UserRepositoryInterface $userRepository;

    public function __construct(
        PaymentValidator $paymentValidator,
        PaymentRepositoryInterface $paymentRepository,
        PaymentsActionInterface $paymentsAction,
        PaymentRecordManagementActionInterface $paymentRecordManagementAction,
        PaymentCancellationServiceInterface $paymentCancellationService,
        UserRepositoryInterface $userRepository
    ){
        $this->paymentValidator = $paymentValidator;
        $this->paymentRepository = $paymentRepository;
        $this->paymentsAction = $paymentsAction;
        $this->paymentRecordManagementAction = $paymentRecordManagementAction;
        $this->paymentCancellationService = $paymentCancellationService;
        $this->userRepository = $userRepository;
    }

    /**
     * Gera o boleto. O curso só é liberado quando a consulta do pagamento trouxer PAID.
     *
     * @param PaymentServiceDTO $dtoService
     * @return PaymentResponseDTO
     */
    public function invoice(PaymentServiceDTO $dtoService): PaymentResponseDTO
    {
        $this->paymentValidator->validate(CrudRules::CREATE, $dtoService);

        $user = $this->userRepository->getUserById($dtoService->user_id);
        $document = preg_replace('/\D/', '', (string) $user->user_doc);

        // conferido antes de cancelar o pendente e criar o novo: a Getnet exige o documento no boleto
        if (strlen($document) < 11 || strlen($document) > 15) {
            throw new BadRequestHttpException("A valid user document is required to generate a boleto");
        }

        $this->cancelPendingForCourse($dtoService);

        $payment = $this->paymentRepository->create(PaymentRepositoryDTO::fromArray([
            'status' => PaymentStatus::PENDING->value,
            'payment_method' => $dtoService->payment_method,
            'value_paid' => $dtoService->value_paid,
            'user_id' => $dtoService->user_id,
            'course_id' => $dtoService->course_id,
        ]));

        $orderId = sprintf('IE-%s-%d', app()->environment(), $payment->id);
        $idempotencyKey = (string) Uuid::uuid5(Uuid::NAMESPACE_URL, $orderId);

        $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
            'order_id' => $orderId,
            'key_invoice' => $idempotencyKey,
        ]));

        [$firstName, $lastName] = array_pad(explode(' ', trim($user->name), 2), 2, null);
        $phone = preg_replace('/\D/', '', (string) $user->phone);
        $address = $dtoService->billing_address ?? [];

        $dtoRequest = PaymentInvoiceServiceDTO::fromArray([
            'idempotency_key' => $idempotencyKey,
            'request_id' => (string) Str::uuid(),
            'amount' => $payment->value_paid,
            'currency' => PaymentCurrency::BRL->value,
            'payment_method' => PaymentMethod::BOLETO->value,
            'order_id' => $orderId,
            'product_type' => 'service',
            'customer_first_name' => mb_substr($firstName, 0, 40),
            'customer_last_name' => $lastName !== null ? mb_substr($lastName, 0, 80) : null,
            'customer_name' => mb_substr($user->name, 0, 40),
            'customer_document_type' => strlen($document) > 11 ? 'CNPJ' : 'CPF',
            'customer_document_number' => $document,
            'customer_email' => $user->email,
            'customer_phone_number' => $phone !== '' && strlen($phone) <= 15 ? $phone : null,
            'billing_street' => $address['street'] ?? null,
            'billing_number' => $address['number'] ?? null,
            'billing_complement' => $address['complement'] ?? null,
            'billing_district' => $address['district'] ?? null,
            'billing_city' => $address['city'] ?? null,
            'billing_state' => $address['state'] ?? null,
            'billing_country' => $address['country'] ?? null,
            'billing_postal_code' => $address['postal_code'] ?? null,
            // "seu número": nosso controle; our_number e vencimento ficam no padrão do banco
            'document_number' => str_pad((string) $payment->id, 15, '0', STR_PAD_LEFT),
        ]);

        $dtoResponse = $this->paymentsAction->invoice($dtoRequest);

        $payment = $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
            // a coluna transaction_id guarda o payment_id da Getnet, usado nas consultas
            'transaction_id' => $dtoResponse->payment_id,
        ]));

        // applyStatus matricula e emite a nota se já vier PAID: a consulta posterior não veria mudança
        $this->paymentRecordManagementAction->applyStatus($payment, PaymentStatus::from($dtoResponse->status));

        if (! in_array($dtoResponse->status, [PaymentStatus::REGISTERED->value, PaymentStatus::PAID->value], true)) {
            Log::warning('Getnet refused the boleto', [
                'payment_id' => $payment->id,
                'status' => $dtoResponse->status,
                'status_label' => $dtoResponse->status_label,
            ]);

            throw new BadRequestHttpException("Boleto was refused by the gateway");
        }

        PaymentCheckStatusJob::dispatch($payment);

        $pdfPath = collect($dtoResponse->links)->firstWhere('rel', 'boleto_pdf')['href'] ?? null;

        return PaymentResponseDTO::fromArray([
            'id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'name' => $user->name,
            'doc' => $document,
            'value_paid' => $payment->value_paid,
            'slip_bar_code' => $dtoResponse->bar_code,
            'slip_pdf_url' => $pdfPath !== null ? config('services.getnet.pre_domain') . $pdfPath : null,
            'due_date' => $dtoResponse->expiration_date !== null
                ? Carbon::createFromFormat('d/m/Y', $dtoResponse->expiration_date)->startOfDay()
                : null,
            'gateway_raw_response' => $dtoResponse->toArray(),
        ]);
    }

    /**
     * Gera o QR Code do PIX. O curso é liberado quando o pagamento passar a APPROVED.
     *
     * @param PaymentServiceDTO $dtoService
     * @return PaymentResponseDTO
     */
    public function pix(PaymentServiceDTO $dtoService): PaymentResponseDTO
    {
        $this->paymentValidator->validate(CrudRules::CREATE, $dtoService);

        $user = $this->userRepository->getUserById($dtoService->user_id);

        $this->cancelPendingForCourse($dtoService);

        $payment = $this->paymentRepository->create(PaymentRepositoryDTO::fromArray([
            'status' => PaymentStatus::PENDING->value,
            'payment_method' => $dtoService->payment_method,
            'value_paid' => $dtoService->value_paid,
            'user_id' => $dtoService->user_id,
            'course_id' => $dtoService->course_id,
        ]));

        $orderId = sprintf('IE-%s-%d', app()->environment(), $payment->id);
        $idempotencyKey = (string) Uuid::uuid5(Uuid::NAMESPACE_URL, $orderId);

        $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
            'order_id' => $orderId,
            'key_create_authorization' => $idempotencyKey,
        ]));

        $dtoResponse = $this->paymentsAction->pix(PaymentPixServiceDTO::fromArray([
            'amount' => $payment->value_paid,
            'currency' => PaymentCurrency::BRL->value,
            'customer_id' => (string) $user->id,
            'order_id' => $orderId,
            'idempotency_key' => $idempotencyKey,
        ]));

        $payment = $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
            // a coluna transaction_id guarda o payment_id da Getnet, usado no cancel e nas consultas
            'transaction_id' => $dtoResponse->payment_id,
        ]));

        // applyStatus matricula e emite a nota se já vier APPROVED: a consulta posterior não veria mudança
        $this->paymentRecordManagementAction->applyStatus($payment, PaymentStatus::from($dtoResponse->status));

        if (in_array($payment->status, [PaymentStatus::DENIED, PaymentStatus::ERROR], true)) {
            Log::warning('Getnet refused the PIX', [
                'payment_id' => $payment->id,
                'status' => $dtoResponse->status,
                'description' => $dtoResponse->description,
            ]);

            throw new BadRequestHttpException("PIX was refused by the gateway");
        }

        PaymentCheckStatusJob::dispatch($payment);

        return PaymentResponseDTO::fromArray([
            'id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'name' => $user->name,
            'doc' => preg_replace('/\D/', '', (string) $user->user_doc),
            'value_paid' => $payment->value_paid,
            'pix_copy_paste' => $dtoResponse->qr_code,
            'due_date' => $dtoResponse->expiration_date_qrcode !== null
                ? Carbon::parse($dtoResponse->expiration_date_qrcode)
                : null,
            'gateway_raw_response' => $dtoResponse->toArray(),
        ]);
    }

    /**
     * Cancela o pagamento PENDING existente para o par user+course, se houver.
     * Garante apenas uma cobranca ativa por curso ao retentar pagamento.
     */
    private function cancelPendingForCourse(PaymentServiceDTO $dto): void
    {
        $pending = $this->paymentRepository->getPendingPaymentByUserAndCourse($dto->user_id, $dto->course_id);

        if ($pending !== null) {
            $this->paymentCancellationService->cancel($pending->id);
        }
    }
}
