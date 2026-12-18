<?php

namespace App\Services\Implementation\Payment;

use App\Actions\Contracts\PaymentsActionInterface;
use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\DTO\Repository\PaymentAuthenticationRepositoryDTO;
use App\DTO\Response\Payment\PaymentAuthenticationResponseDTO;
use App\DTO\Service\Payment\PaymentCardTokenServiceDTO;
use App\DTO\Service\Payment\PaymentContinue3DSServiceDTO;
use App\DTO\Service\Payment\PaymentInit3DSServiceDTO;
use App\DTO\Service\Payment\PaymentValidate3DSServiceDTO;
use App\DTO\Service\PaymentAuthenticationServiceDTO;
use App\DTO\Service\PaymentServiceDTO;
use App\Enums\Payment\Payment3DSStatus;
use App\Enums\Payment\PaymentCurrency;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Payment;
use App\Models\PaymentAuthentication;
use App\Repositories\Contracts\PaymentAuthenticationRepositoryInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Contracts\Payment\PaymentAuthenticationServiceInterface;
use App\Services\Contracts\Payment\PaymentCancellationServiceInterface;
use App\Validators\Payment\PaymentValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class PaymentAuthenticationService implements PaymentAuthenticationServiceInterface
{
    private PaymentValidator $paymentValidator;
    private PaymentRepositoryInterface $paymentRepository;
    private PaymentAuthenticationRepositoryInterface $authenticationRepository;
    private PaymentsActionInterface $paymentsAction;
    private PaymentCancellationServiceInterface $paymentCancellationService;

    public function __construct(
        PaymentValidator $paymentValidator,
        PaymentRepositoryInterface $paymentRepository,
        PaymentAuthenticationRepositoryInterface $authenticationRepository,
        PaymentsActionInterface $paymentsAction,
        PaymentCancellationServiceInterface $paymentCancellationService
    ){
        $this->paymentValidator = $paymentValidator;
        $this->paymentRepository = $paymentRepository;
        $this->authenticationRepository = $authenticationRepository;
        $this->paymentsAction = $paymentsAction;
        $this->paymentCancellationService = $paymentCancellationService;
    }

    /**
     * Cria o pagamento PENDING, tokeniza o cartão e inicia a autenticação.
     * Os dados do cartão só passam para a Getnet; nada deles é gravado.
     */
    public function init3DS(PaymentAuthenticationServiceDTO $dto): PaymentAuthenticationResponseDTO
    {
        $this->paymentValidator->validate(CrudRules::CREATE, PaymentServiceDTO::fromArray([
            'user_id' => $dto->user_id,
            'course_id' => $dto->course_id,
            'payment_method' => $dto->payment_method,
            'value_paid' => $dto->value_paid,
        ]));

        $pending = $this->paymentRepository->getPendingPaymentByUserAndCourse($dto->user_id, $dto->course_id);

        if ($pending !== null) {
            $this->paymentCancellationService->cancel($pending->id);
        }

        $payment = $this->paymentRepository->create(PaymentRepositoryDTO::fromArray([
            'status' => PaymentStatus::PENDING->value,
            'payment_method' => $dto->payment_method,
            'value_paid' => $dto->value_paid,
            'user_id' => $dto->user_id,
            'course_id' => $dto->course_id,
        ]));

        $token = $this->paymentsAction->tokenizeCard(PaymentCardTokenServiceDTO::fromArray([
            'card_number' => $dto->card_number,
            'customer_id' => (string) $dto->user_id,
        ]));

        $md = (string) Str::uuid();

        $response = $this->paymentsAction->init3DS(PaymentInit3DSServiceDTO::fromArray([
            'currency' => PaymentCurrency::BRL->value,
            'md' => $md,
            'term_url' => config('services.getnet.three_ds_term_url'),
            'amount' => $payment->value_paid,
            'payment_method' => [
                'number_token' => $token->number_token,
                'security_code' => $dto->card_security_code,
                'expiration_month' => $dto->card_expiration_month,
                'expiration_year' => $dto->card_expiration_year,
            ],
            'operation' => $payment->payment_method === PaymentMethod::DEBIT ? 'DEBIT' : 'CREDIT',
            'extra_fields' => $dto->billing_address ? ['billing_address' => $dto->billing_address] : null,
        ]));

        // uma recusa pode vir sem transaction_id, e aí não há autenticação para registrar
        if ($response->transaction_id === null) {
            $this->refuse($payment);
        }

        $authentication = $this->authenticationRepository->create(PaymentAuthenticationRepositoryDTO::fromArray([
            'payment_id' => $payment->id,
            'md' => $md,
            'transaction_id' => $response->transaction_id,
            'tx_id' => $response->tx_id,
            'xid' => $response->xid,
            'protocol' => $response->protocol,
            'status' => $response->status,
            'card_fingerprint' => hash_hmac('sha256', $dto->card_number, config('app.key')),
        ]));

        if ($authentication->status === Payment3DSStatus::DENIED) {
            $this->refuse($payment);
        }

        return $this->response($authentication, [
            'tds_method_content' => $response->tds_method_content,
            'redirect_html_template' => $response->redirect_html_template,
        ]);
    }

    public function continue3DS(PaymentAuthenticationServiceDTO $dto): PaymentAuthenticationResponseDTO
    {
        $authentication = $this->openAuthentication($dto, [
            Payment3DSStatus::PENDING,
            Payment3DSStatus::PENDING_ENROLMENT_CONTINUE,
        ]);

        $response = $this->paymentsAction->continue3DS(PaymentContinue3DSServiceDTO::fromArray([
            'transaction_id' => $authentication->transaction_id,
            'xid' => $authentication->xid,
        ]));

        $authentication = $this->store($authentication, $response->toArray());

        return $this->response($authentication, [
            'redirect_html_template' => $response->redirect_html_template,
            'acs_redirect_form' => $response->acs_redirect_form,
        ]);
    }

    public function validate3DS(PaymentAuthenticationServiceDTO $dto): PaymentAuthenticationResponseDTO
    {
        $authentication = $this->openAuthentication($dto, [
            Payment3DSStatus::PENDING,
            Payment3DSStatus::PENDING_CHALLENGE,
        ]);

        $response = $this->paymentsAction->validate3DS(PaymentValidate3DSServiceDTO::fromArray([
            'token' => $dto->token,
        ]));

        // o token vem do navegador: a resposta precisa ser desta mesma autenticação
        $sameTransaction = $response->transaction_id === $authentication->transaction_id;

        if (!$sameTransaction && $response->md !== $authentication->md) {
            throw new BadRequestHttpException("The authentication response does not match this attempt");
        }

        return $this->response($this->store($authentication, $response->toArray()));
    }

    /**
     * Busca a tentativa pelo md e confere se o passo pode ser executado agora.
     *
     * @param PaymentAuthenticationServiceDTO $dto
     * @param Payment3DSStatus[] $expected
     */
    private function openAuthentication(PaymentAuthenticationServiceDTO $dto, array $expected): PaymentAuthentication
    {
        $authentication = $this->authenticationRepository
            ->list(PaymentAuthenticationRepositoryDTO::fromArray(['md' => $dto->md, 'perPage' => 'all']))
            ->first();

        if ($dto->md === null || $authentication === null) {
            throw (new ModelNotFoundException())->setModel(PaymentAuthentication::class);
        }

        // user_id só vem nulo para Admin e Developer
        if ($dto->user_id !== null && $authentication->payment?->user_id !== $dto->user_id) {
            throw new AuthorizationException("Forbidden Access");
        }

        if ($authentication->payment?->status !== PaymentStatus::PENDING || !in_array($authentication->status, $expected, true)) {
            throw new BadRequestHttpException("This 3DS step is not allowed in the current status");
        }

        return $authentication;
    }

    /** Grava o resultado do passo; uma recusa encerra também o pagamento. */
    private function store(PaymentAuthentication $authentication, array $response): PaymentAuthentication
    {
        $authentication = $this->authenticationRepository->update(PaymentAuthenticationRepositoryDTO::fromArray([
            'status' => $response['status'],
            'tx_id' => $response['tx_id'] ?? null,
            'xid' => $response['xid'] ?? null,
            'protocol' => $response['protocol'] ?? null,
            'eci' => $response['eci'] ?? null,
            'cavv' => $response['cavv'] ?? null,
            'ds_trans_id' => $response['ds_trans_id'] ?? null,
        ]), $authentication);

        if ($authentication->status === Payment3DSStatus::DENIED) {
            $this->refuse($authentication->payment);
        }

        return $authentication;
    }

    private function refuse(Payment $payment): never
    {
        $this->paymentRepository->update($payment, PaymentRepositoryDTO::fromArray([
            'status' => PaymentStatus::DENIED->value,
        ]));

        throw new BadRequestHttpException("3DS authentication was refused");
    }

    private function response(PaymentAuthentication $authentication, array $challenge = []): PaymentAuthenticationResponseDTO
    {
        return new PaymentAuthenticationResponseDTO(...$challenge, ...[
            'id' => $authentication->id,
            'payment_id' => $authentication->payment_id,
            'md' => $authentication->md,
            'status' => $authentication->status,
        ]);
    }
}
