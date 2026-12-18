<?php

namespace App\Actions\Implementation\PaymentActions;

use App\DTO\Repository\NfseRepositoryDTO;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\Enums\NfseStatus;
use App\Events\SubscriptionUserEnrollmentEvent;
use App\Jobs\NfseCancelJob;
use App\Models\Payment;
use App\Repositories\Contracts\NfseRepositoryInterface;
use App\Repositories\Contracts\User\UserCoursesRepositoryInterface;

/** Desfaz o que um pagamento cancelado ou estornado havia liberado: matrícula e nota fiscal. */
class PaymentRevokeAccessAction
{
    public function __construct(
        private UserCoursesRepositoryInterface $userCoursesRepository,
        private NfseRepositoryInterface $nfseRepository
    ){}

    public function execute(Payment $payment): void
    {
        if ($this->userCoursesRepository->deleteByPayment($payment->id) > 0){
            // refaz as subscriptions de matrícula a partir dos cursos que sobraram
            SubscriptionUserEnrollmentEvent::dispatch($payment->user);
        }

        $invoices = $this->nfseRepository->getNfes(NfseRepositoryDTO::fromArray([
            'payment_id' => $payment->id,
            'perPage' => 'all',
        ]));

        foreach ($invoices as $invoice){
            if (in_array($invoice->status, [NfseStatus::CANCELED, NfseStatus::ERROR], true)){
                continue;
            }

            NfseCancelJob::dispatch(NfseServiceDTO::fromArray(['invoice_id' => $invoice->invoice_id]))->afterCommit();
        }
    }
}
