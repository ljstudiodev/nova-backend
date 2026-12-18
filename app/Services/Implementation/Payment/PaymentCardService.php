<?php

namespace App\Services\Implementation\Payment;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\Actions\Contracts\PaymentsActionInterface;
use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\DTO\Repository\PaymentAuthenticationRepositoryDTO;
use App\DTO\Response\Payment\PaymentResponseDTO;
use App\DTO\Service\Payment\PaymentAdjustmentServiceDTO;
use App\DTO\Service\Payment\PaymentCaptureServiceDTO;
use App\DTO\Service\Payment\PaymentCreateAuthorizeServiceDTO;
use App\DTO\Service\PaymentServiceDTO;
use App\Enums\Payment\Payment3DSStatus;
use App\Enums\Payment\PaymentApiRequest;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\Payment\PaymentCurrency;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RulesToValidators\CrudRules;
use App\Jobs\PaymentCheckStatusJob;
use App\Models\PaymentAuthentication;
use App\Repositories\Contracts\PaymentAuthenticationRepositoryInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Contracts\Payment\PaymentCardServiceInterface;
use App\Validators\Payment\PaymentValidator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class PaymentCardService implements PaymentCardServiceInterface
{
    private PaymentValidator $paymentValidator;
    private PaymentRepositoryInterface $paymentRepository;
    private PaymentsActionInterface $paymentsAction;
    private PaymentRecordManagementActionInterface $paymentRecordManagementAction;
    private UserRepositoryInterface $userRepository;
    private PaymentAuthenticationRepositoryInterface $paymentAuthenticationRepository;

    public function __construct(
        PaymentValidator $paymentValidator,
        PaymentRepositoryInterface $paymentRepository,
        PaymentsActionInterface $paymentsAction,
        PaymentRecordManagementActionInterface $paymentRecordManagementAction,
        UserRepositoryInterface $userRepository,
        PaymentAuthenticationRepositoryInterface $paymentAuthenticationRepository
    ){
        $this->paymentValidator = $paymentValidator;
        $this->paymentRepository = $paymentRepository;
        $this->paymentsAction = $paymentsAction;
        $this->paymentRecordManagementAction = $paymentRecordManagementAction;
        $this->userRepository = $userRepository;
        $this->paymentAuthenticationRepository = $paymentAuthenticationRepository;
    }

    /**
     * @param PaymentServiceDTO $dtoService
     * @return PaymentResponseDTO
     */
    public function createAuthorization(PaymentServiceDTO $dtoService): PaymentResponseDTO
    {
        $this->paymentValidator->validate(CrudRules::CREATE, $dtoService);

        $authentication = $this->authenticated3DS($dtoService);

        // a cobrança usa o pagamento criado no init do 3DS
        $payment = $authentication->payment;

        $orderId = sprintf('IE-%s-%d', app()->environment(), $payment->id);
        $idempotencyKey = (string) Uuid::uuid5(Uuid::NAMESPACE_URL, $orderId);
        $user = $this->userRepository->getUserById($dtoService->user_id);
        $document = preg_replace('/\D/', '', (string) $user->user_doc);

        $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
            'order_id' => $orderId,
            'key_create_authorization' => $idempotencyKey,
        ]));

        $dtoResponse = $this->paymentsAction->createAuthorize(
            PaymentCreateAuthorizeServiceDTO::fromArray(array_merge($dtoService->toCreateAuthorizeArray(), [
                'order_id' => $orderId,
                'idempotency_key' => $idempotencyKey,
                'currency' => PaymentCurrency::BRL->value,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_document_number' => $document,
                'customer_document_type' => strlen($document) > 11 ? 'CNPJ' : 'CPF',
            ], $this->authenticationData($authentication)))
        );

        $payment = $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
            // a coluna transaction_id guarda o payment_id da Getnet, usado no cancel, nas consultas e no ajuste
            'transaction_id' => $dtoResponse->payment_id,
        ]));

        PaymentCheckStatusJob::dispatch($payment);

        return PaymentResponseDTO::fromArray([
            'id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'name' => $user->name,
            'doc' => $document,
            'value_paid' => $payment->value_paid,
            'card_brand' => PaymentCardBrand::tryFrom($dtoResponse->brand ?? $dtoService->card_brand ?? ''),
            'card_last_digits' => substr($dtoService->card_number, -4),
            'installments' => (string) $dtoService->installments,
            'gateway_raw_response' => $dtoResponse->toArray(),
        ]);
    }

    /**
     * @param PaymentServiceDTO $dtoService
     * @return PaymentResponseDTO
     */
    public function adjustment(PaymentServiceDTO $dtoService, int $id): PaymentResponseDTO
    {
        $this->paymentValidator->validate(CrudRules::UPDATE, $dtoService);

        $payment = $this->paymentRepository->getPaymentById($id);

        $dtoRequest = PaymentAdjustmentServiceDTO::fromArray([
            // chave nova: repetir a da criação faria a Getnet devolver a resposta antiga
            'idempotency_key' => (string) Str::uuid(),
            'request_id' => (string) Str::uuid(),
            'amount' => $dtoService->value_paid,
            'payment_id' => $payment->transaction_id,
            'payment_method' => $payment->payment_method->value,
        ]);

        $dtoResponse = $this->paymentsAction->adjustment($dtoRequest);

        // ajuste recusado não muda a pré-autorização que já existe
        if (! in_array($dtoResponse->status, [PaymentStatus::AUTHORIZED->value, PaymentStatus::APPROVED->value], true)) {
            throw new BadRequestHttpException("Payment adjustment was refused by the gateway");
        }

        $paymentAdjusted = $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
            'status' => $dtoResponse->status,
            'value_paid' => $dtoService->value_paid,
        ]));

        return PaymentResponseDTO::fromArray([
            'id' => $paymentAdjusted->id,
            'transaction_id' => $paymentAdjusted->transaction_id,
            'payment_method' => $paymentAdjusted->payment_method,
            'status' => $paymentAdjusted->status,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'name' => $paymentAdjusted->user->name,
            'doc' => preg_replace('/\D/', '', (string) $paymentAdjusted->user->user_doc),
            'value_paid' => $paymentAdjusted->value_paid,
            'gateway_raw_response' => $dtoResponse->toArray(),
        ]);
    }

    /**
     * @param PaymentServiceDTO $dtoService
     * @return PaymentResponseDTO
     */
    public function capture(PaymentServiceDTO $dtoService, int $id): PaymentResponseDTO
    {
        $this->paymentValidator->validate(CrudRules::UPDATE, $dtoService);

        $payment = $this->paymentRepository->getPaymentById($id);

        if (! in_array($payment->payment_method, [PaymentMethod::CREDIT_PRE_AUTHORIZATION, PaymentMethod::CREDIT_AUTHORIZATION], true)) {
            throw new BadRequestHttpException("Payment Method cannot be captured");
        }

        if ($payment->status !== PaymentStatus::AUTHORIZED) {
            throw new BadRequestHttpException("Payment cannot be captured in its current status");
        }

        if ($dtoService->value_paid > $payment->value_paid) {
            throw new BadRequestHttpException("Capture amount cannot exceed the authorized amount");
        }

        $dtoRequest = PaymentCaptureServiceDTO::fromArray([
            'idempotency_key' => (string) Str::uuid(),
            'payment_id' => $payment->transaction_id,
            'amount' => $dtoService->value_paid,
        ]);

        $dtoResponse = $this->paymentsAction->capture($dtoRequest);

        // captura recusada não muda a autorização que já existe
        if ($dtoResponse->status !== PaymentStatus::CAPTURED->value) {
            Log::warning('Getnet refused the payment capture', [
                'payment_id' => $payment->id,
                'status' => $dtoResponse->status,
                'reason_code' => $dtoResponse->reason_code,
                'reason_message' => $dtoResponse->reason_message,
            ]);

            throw new BadRequestHttpException("Payment capture was refused by the gateway");
        }

        // matricula e emite a nota: a consulta posterior já encontra CAPTURED e não faria isso
        $this->paymentRecordManagementAction->applyStatus($payment, PaymentStatus::CAPTURED, $dtoService->value_paid);

        return PaymentResponseDTO::fromArray([
            'id' => $payment->id,
            'transaction_id' => $payment->transaction_id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
            'name' => $payment->user->name,
            'doc' => preg_replace('/\D/', '', (string) $payment->user->user_doc),
            'value_paid' => $payment->value_paid,
            'gateway_raw_response' => $dtoResponse->toArray(),
        ]);
    }

    /**
     * @param PaymentServiceDTO $dtoService
     * @return PaymentAuthentication
     */
    private function authenticated3DS(PaymentServiceDTO $dtoService): PaymentAuthentication{
        $authentication = $this->paymentAuthenticationRepository
            ->list(PaymentAuthenticationRepositoryDTO::fromArray(['md' => $dtoService->md, 'perPage' => 'all']))
            ->first();

        $payment = $authentication?->payment;

        // sem md o list não filtra e devolveria a autenticação de qualquer um
        $valid = $dtoService->md !== null
            && $authentication?->status === Payment3DSStatus::AUTHENTICATED
            && hash_equals((string) $authentication->card_fingerprint, hash_hmac('sha256', $dtoService->card_number, config('app.key')))
            && $payment !== null
            && $payment->user_id === $dtoService->user_id
            && $payment->course_id === $dtoService->course_id
            && $payment->value_paid === $dtoService->value_paid
            && $payment->payment_method->value === $dtoService->payment_method
            && $payment->status === PaymentStatus::PENDING
            && $payment->transaction_id === null; // ainda não foi usada

        if (!$valid) {
            throw new BadRequestHttpException("A valid 3DS authentication is required");
        }

        return $authentication;
    }

    /** Campos do 3DS no formato da cobrança: ucaf é o cavv e tdsdsxid é o ds_trans_id. */
    /**
     * @param PaymentAuthentication $authentication
     * @return array
     */
    private function authenticationData(PaymentAuthentication $authentication): array
    {
        // o enrolment devolve "3DS2.2.0" e a cobrança espera só a versão
        preg_match('/\d+\.\d+\.\d+/', (string) $authentication->protocol, $version);

        return [
            'xid' => $authentication->xid,
            'ucaf' => $authentication->cavv,
            'eci' => $authentication->eci,
            'tdsdsxid' => $authentication->ds_trans_id,
            'tdsver' => $version[0] ?? null,
        ];
    }

}
