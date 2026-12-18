<?php

namespace App\Services\Implementation\Nfse;

use App\Actions\Implementation\NfeActions\NfseDocPdfApiAction;
use App\Actions\Implementation\NotificationActions\NfseCanceledAction;
use App\Actions\Implementation\NotificationActions\NfseDocReadyAction;
use App\Actions\Implementation\NotificationActions\NfseErrorAction;
use App\Actions\Implementation\NotificationActions\NfseIssuedAction;
use App\DTO\Repository\NfseRepositoryDTO;
use App\DTO\Service\Nfse\NfseServiceDTO;
use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use App\Enums\NfseStatus;
use App\Enums\NotificationChannel;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use App\Events\NotificationEvent;
use App\Repositories\Implementation\NfseRepository;
use App\Services\Contracts\Nfse\NfseWebhookServiceInterface;
use App\Validators\Nfe\NfseWebhookValidator;

class NfseWebhookService implements NfseWebhookServiceInterface
{
    private NfseWebhookValidator $nfeValidator;
    private NfseRepository $repository;
    public function __construct(NfseWebhookValidator $nfeValidator, NfseRepository $repository){
        $this->nfeValidator = $nfeValidator;
        $this->repository = $repository;
    }
    public function docReadyWebhook(NfseWebhookServiceDTO $dtoService): void
    {
        $this->nfeValidator->validate($dtoService, NfseWebhookValidators::DOC_READY);
        $responseDto = app(NfseDocPdfApiAction::class)->execute(NfseServiceDTO::fromArray(['invoice_id' => $dtoService->invoice_id]));
        $nfe = $this->repository->getNfeByInvoiceId(NfseRepositoryDTO::fromArray(['invoice_id' => $dtoService->invoice_id]));
        NotificationEvent::dispatch([
            'userNotifiable' => $nfe->payment->user,
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseDocReadyAction::class),
            'content' => [
                'subject' => 'Nfse ' . $dtoService->status,
                'nfse_binary' => $responseDto->docBin,
                'action_url' => config('app.frontend_url') . '/payments/' . $nfe->payment->transaction_id,
                'nfse_value' => $nfe->payment->value_paid,
            ],
        ]);
    }

    public function canceledWebhook(NfseWebhookServiceDTO $dtoService): void
    {
        $this->nfeValidator->validate($dtoService, NfseWebhookValidators::CANCELED);

        $dtoRepository = NfseRepositoryDTO::fromArray([
            'invoice_id' => $dtoService->invoice_id,
            'status' => $dtoService->status
        ]);

        $nfe = $this->repository->getNfeByInvoiceId($dtoRepository);
        $this->repository->update($dtoRepository, $nfe);
        NotificationEvent::dispatch([
            'userNotifiable' => $nfe->payment->user,
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseCanceledAction::class),
            'content' => [
                'subject' => 'Nfse ' . $dtoService->status,
                'action_url' => config('app.frontend_url') . '/payments/' . $nfe->payment->transaction_id,
                'nfse_value' => $nfe->payment->value_paid,
                'numeroNfse' => $dtoService->numeroNfse,
                'canceledAt' => $dtoService->canceledAt,
            ],
        ]);
    }

    public function issuedWebhook(NfseWebhookServiceDTO $dtoService): void
    {
        $this->nfeValidator->validate($dtoService, NfseWebhookValidators::ISSUED);

        $dtoRepository = NfseRepositoryDTO::fromArray([
            'invoice_id' => $dtoService->invoice_id,
            'status' => $dtoService->status
        ]);

        $nfe = $this->repository->getNfeByInvoiceId($dtoRepository);
        $this->repository->update($dtoRepository, $nfe);
        NotificationEvent::dispatch([
            'userNotifiable' => $nfe->payment->user,
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseIssuedAction::class),
            'content' => [
                'subject' => 'Nfse ' . $dtoService->status,
                'action_url' => config('app.frontend_url') . '/payments/' . $nfe->payment->transaction_id,
                'chNFSe' => $dtoService->chNFSe,
                'nNFSe' => $dtoService->nNFSe,
                'nfse_value' => $nfe->payment->value_paid,
            ],
        ]);
    }

    public function errorWebhook(NfseWebhookServiceDTO $dtoService): void
    {
        $this->nfeValidator->validate($dtoService, NfseWebhookValidators::ERROR);

        $dtoRepository = NfseRepositoryDTO::fromArray([
            'invoice_id' => $dtoService->invoice_id,
            'status' => $dtoService->status
        ]);

        $nfe = $this->repository->getNfeByInvoiceId($dtoRepository);
        $this->repository->update($dtoRepository, $nfe);
        NotificationEvent::dispatch([
            'userNotifiable' => $nfe->payment->user,
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseErrorAction::class),
            'content' => [
                'subject' => 'Nfse ' . $dtoService->status,
                'action_url' => config('app.frontend_url') . '/payments/' . $nfe->payment->transaction_id,
                'errorCode' => $dtoService->errorCode,
                'errorMessage' => $dtoService->errorMessage,
                'nfse_value' => $nfe->payment->value_paid,
            ],
        ]);
    }
}
