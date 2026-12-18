<?php

namespace App\Actions\Implementation\PaymentActions;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\DTO\Repository\Payment\PaymentSyncUserCourseRepositoryDTO;
use App\DTO\Response\Payment\PaymentGetByIdempotentKeyResponseDTO;
use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Jobs\NfseQueueJob;
use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\User\UserCoursesRepositoryInterface;
use App\Utils\PaymentApiUtils;
use App\Validators\Payment\PaymentRecordManagementResponseValidator;
use Illuminate\Support\Facades\DB;

class PaymentRecordManagementAction extends PaymentApiUtils implements PaymentRecordManagementActionInterface
{
    /** Status em que o dinheiro foi capturado: liberam o curso e a nota fiscal. */
    private const PAID_STATUSES = [PaymentStatus::APPROVED, PaymentStatus::CAPTURED, PaymentStatus::PAID];

    /** Status em que o dinheiro voltou: o acesso e a nota são desfeitos. */
    private const REVOKED_STATUSES = [PaymentStatus::CANCELED, PaymentStatus::REFUNDED];

    private PaymentRecordManagementResponseValidator $apiResponseValidator;
    private PaymentRepositoryInterface $repository;
    private UserCoursesRepositoryInterface $userCoursesRepository;
    public function __construct(PaymentRecordManagementResponseValidator $apiResponseValidator, PaymentRepositoryInterface $repository, UserCoursesRepositoryInterface $userCoursesRepository){

        $this->apiResponseValidator = $apiResponseValidator;
        $this->repository = $repository;
        $this->userCoursesRepository = $userCoursesRepository;
    }

    public function getTransaction(Payment $payment): PaymentGetTransactionResponseDTO
    {
        // a documentação da Getnet recebe o payment_id no caminho: /info/{payment_id}
        $response = $this->getRequest(PaymentApiEndpointsEnum::PAYMENT_GET_TRANSACTION, $payment->transaction_id);

        $this->handleResponse($response, true);
        $dtoResponse = PaymentGetTransactionResponseDTO::fromResponse($response->object());

        $this->apiResponseValidator->validate(PaymentApiEndpointsEnum::PAYMENT_GET_TRANSACTION, $dtoResponse);

        // boleto e PIX cancelados só do nosso lado seguem em aberto na Getnet: não reabrir (se forem pagos, o status muda)
        $openStatus = match ($payment->payment_method) {
            PaymentMethod::BOLETO => PaymentStatus::REGISTERED,
            PaymentMethod::INSTANT_TRANSFER => PaymentStatus::PENDING,
            default => null,
        };
        $stillCanceled = $payment->status === PaymentStatus::CANCELED && $dtoResponse->status === $openStatus?->value;

        if (! $stillCanceled && $payment->status->value !== $dtoResponse->status){
            $this->applyStatus($payment, PaymentStatus::from($dtoResponse->status));
        }

        return $dtoResponse;
    }

    public function applyStatus(Payment $payment, PaymentStatus $status, ?int $valuePaid = null): void
    {
        $revoked = in_array($status, self::REVOKED_STATUSES, true);

        $dtoRepository = PaymentRepositoryDTO::fromArray(array_filter([
            'status' => $status->value,
            'value_paid' => $valuePaid,
        ], fn ($value) => $value !== null));

        DB::transaction(function () use ($dtoRepository, $payment, $status, $revoked) {
            // webhook, job de verificação e requisição podem aplicar o mesmo status ao mesmo tempo:
            // com a linha travada e relida, só o primeiro matricula e emite a nota
            $this->repository->lockPayment($payment);

            // APPROVED -> CAPTURED não pode matricular nem emitir a nota de novo
            $becamePaid = $this->becamePaid($payment->status, $status);

            $this->repository->update($payment, $dtoRepository);

            if ($revoked){
                app(PaymentRevokeAccessAction::class)->execute($payment);
            }

            if ($becamePaid){
                $pivot = $this->userCoursesRepository->syncWithPayment(PaymentSyncUserCourseRepositoryDTO::fromArray([
                    'user_id' => $payment->user_id,
                    'course_id' => $payment->course_id,
                    'payment_id' => $payment->id,
                ]));

                if ($pivot->trashed()){
                    $this->userCoursesRepository->restoreUserCourse($pivot);
                }

                NfseQueueJob::dispatch(NfseServiceDTO::fromArray([
                    'payment_id' => $payment->id,
                    'doc' => $payment->user->user_doc,
                    'name' => $payment->user->name,
                    'value' => $payment->value_paid,
                    'tax' => 2.0,
                    'description' => 'Contrato de Prestação de Serviços Educacionais (ou de treinamento e capacitação) por meio eletrônico.',
                ]));
            }
        });
    }

    /**
     * Só leitura: o histórico de uma chave antiga não é o estado atual da transação (a chave de criação de um
     * pagamento cancelado ainda responde APPROVED). A sincronização do pagamento fica no getTransaction.
     */
    public function getTransactionByIdempotencyKey(Payment $payment, string $idempotencyKey): PaymentGetByIdempotentKeyResponseDTO
    {
        // /info/{payment_id}/{idempotency_key}
        $response = $this->getRequest(
            PaymentApiEndpointsEnum::PAYMENT_GET_TRANSACTION,
            [$payment->transaction_id, $idempotencyKey]
        );

        $this->handleResponse($response, true);
        $dtoResponse = PaymentGetByIdempotentKeyResponseDTO::fromResponse($response->object());

        $this->apiResponseValidator->validateByIdempotencyKey(PaymentApiEndpointsEnum::PAYMENT_GET_TRANSACTION, $dtoResponse);

        return $dtoResponse;
    }

    private function becamePaid(PaymentStatus $current, PaymentStatus $new): bool
    {
        return ! in_array($current, self::PAID_STATUSES, true)
            && in_array($new, self::PAID_STATUSES, true);
    }
}
