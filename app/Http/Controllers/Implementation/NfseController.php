<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\Nfse\NfseServiceDTO;
use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Nfse\NfseCanceledRequest;
use App\Http\Requests\Nfse\NfseCancelRequest;
use App\Http\Requests\Nfse\NfseDocReadyRequest;
use App\Http\Requests\Nfse\NfseErrorRequest;
use App\Http\Requests\Nfse\NfseIssuedRequest;
use App\Http\Requests\Nfse\NfseListRequest;
use App\Http\Requests\Nfse\NfseShowRequest;
use App\Http\Resources\NfseRersource;
use App\Jobs\NfseCanceledJob;
use App\Jobs\NfseCancelJob;
use App\Jobs\NfseDocReadyJob;
use App\Jobs\NfseErrorJob;
use App\Jobs\NfseIssuedJob;
use App\Services\Contracts\Nfse\NfseServiceInterface;
use App\Services\Contracts\Nfse\NfseWebhookServiceInterface;
use App\Services\Implementation\Nfse\NfseWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NfseController extends Controller
{
    private NfseServiceInterface $service;
    public function __construct(NfseServiceInterface $service){
        $this->service = $service;
    }

    public function canceledWebhook(NfseCanceledRequest $request): void{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        NfseCanceledJob::dispatch(NfseWebhookServiceDTO::fromArray($request->validated()));
    }

    public function issuedWebhook(NfseIssuedRequest $request): void{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        NfseIssuedJob::dispatch(NfseWebhookServiceDTO::fromArray($request->validated()));
    }

    public function errorWebhook(NfseErrorRequest $request): void{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        NfseErrorJob::dispatch(NfseWebhookServiceDTO::fromArray($request->validated()));
    }

    public function docReadyWebhook(NfseDocReadyRequest $request){
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        NfseDocReadyJob::dispatch(NfseWebhookServiceDTO::fromArray($request->validated()));
    }

    public function list(NfseListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        return NfseRersource::collection($this->service->list(NfseServiceDTO::fromArray($request->validated())));
    }

    public function show(NfseShowRequest $request, string $invoice_id): NfseRersource{
        $this->validateHeaders($request);
        return new NfseRersource($this->service->show(NfseServiceDTO::fromArray(['invoice_id' => $invoice_id])));
    }

    public function cancel(NfseCancelRequest $request, string $invoice_id): JsonResponse{
        $this->validateHeaders($request);
        NfseCancelJob::dispatch(NfseServiceDTO::fromArray(['invoice_id' => $invoice_id]));
        return response()->json(['message' => 'Cancelamento da NFe solicitado'], 202);
    }
}
