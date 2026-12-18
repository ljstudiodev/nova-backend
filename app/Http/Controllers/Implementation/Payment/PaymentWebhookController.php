<?php

namespace App\Http\Controllers\Implementation\Payment;

use App\DTO\Service\Payment\PaymentWebhookServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhook\PaymentWebhookGetSubscriptionRequest;
use App\Http\Requests\PaymentWebhook\PaymentWebhookListAllSubscriptionsRequest;
use App\Http\Requests\PaymentWebhook\PaymentWebhookListSubscribedEventRequest;
use App\Http\Requests\PaymentWebhook\PaymentWebhookResendNotificationRequest;
use App\Http\Requests\PaymentWebhook\PaymentWebhookSubscribeRequest;
use App\Http\Requests\PaymentWebhook\PaymentWebhookUnsubscribeRequest;
use App\Http\Resources\PaymentWebhookResource;
use App\Services\Contracts\Payment\PaymentWebhookServiceInterface;

/** Gerenciamento das inscrições de webhook na Getnet. Quem recebe as notificações é outra rota. */
class PaymentWebhookController extends Controller
{
    private PaymentWebhookServiceInterface $service;
    public function __construct(PaymentWebhookServiceInterface $service){
        $this->service = $service;
    }

    /**
     * @OA\Post(
     *      path="/api/payments-webhooks/subscriptions",
     *      tags={"Payment Webhooks"},
     *      security={{"bearerAuth":{}}},
     *      summary="Subscribe to Getnet webhook events",
     *      description="Inscreve os eventos que ainda não estão inscritos; sem events, usa os que mudam o acesso ao curso. URL e credenciais vêm da configuração. A falha de um evento não impede os demais.",
     *      @OA\RequestBody(required=false, @OA\JsonContent(
     *          @OA\Property(property="events", type="array", @OA\Items(type="string", example="APPROVED_TRANSACTIONS"))
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="subscribed", type="array", @OA\Items(type="string", example="APPROVED_TRANSACTIONS")),
     *          @OA\Property(property="already_subscribed", type="array", @OA\Items(type="string", example="APPROVED_TRANSACTIONS")),
     *          @OA\Property(property="failed", type="object", description="evento => mensagem")
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function subscribe(PaymentWebhookSubscribeRequest $request): PaymentWebhookResource{
        $this->validateHeaders($request);
        $dtoService = PaymentWebhookServiceDTO::fromArray($request->validated());

        return new PaymentWebhookResource($this->service->subscribe($dtoService));
    }

    /**
     * @OA\Get(
     *      path="/api/payments-webhooks/subscriptions",
     *      tags={"Payment Webhooks"},
     *      security={{"bearerAuth":{}}},
     *      summary="List the subscribed events",
     *      description="Consulta direta na Getnet.",
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="subscriptions", type="array", @OA\Items(type="object"))
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getListSubscribedEvents(PaymentWebhookListSubscribedEventRequest $request): PaymentWebhookResource{
        $this->validateHeaders($request);
        $dtoService = PaymentWebhookServiceDTO::fromArray($request->validated());

        return new PaymentWebhookResource($this->service->getListSubscribedEvents($dtoService));
    }

    /**
     * @OA\Get(
     *      path="/api/payments-webhooks/subscriptions/{event_name}",
     *      tags={"Payment Webhooks"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get the subscription of an event",
     *      description="Consulta direta na Getnet.",
     *      @OA\Parameter(name="event_name", in="path", required=true, @OA\Schema(type="string", example="APPROVED_TRANSACTIONS")),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="subscription", type="object", description="subscription_id, seller_id, event, callback_url e authentication_type")
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getSubscription(PaymentWebhookGetSubscriptionRequest $request): PaymentWebhookResource{
        $this->validateHeaders($request);
        $dtoService = PaymentWebhookServiceDTO::fromArray($request->validated());

        return new PaymentWebhookResource($this->service->getSubscription($dtoService));
    }

    /**
     * @OA\Delete(
     *      path="/api/payments-webhooks/subscriptions/{event_name}",
     *      tags={"Payment Webhooks"},
     *      security={{"bearerAuth":{}}},
     *      summary="Unsubscribe from an event",
     *      description="A Getnet deixa de enviar o evento.",
     *      @OA\Parameter(name="event_name", in="path", required=true, @OA\Schema(type="string", example="APPROVED_TRANSACTIONS")),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="unsubscribed", type="string", example="APPROVED_TRANSACTIONS")
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Payment Failed."))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function unsubscribe(PaymentWebhookUnsubscribeRequest $request): PaymentWebhookResource{
        $this->validateHeaders($request);
        $dtoService = PaymentWebhookServiceDTO::fromArray($request->validated());

        return new PaymentWebhookResource($this->service->unsubscribe($dtoService));
    }

    /**
     * @OA\Get(
     *      path="/api/payments-webhooks/subscriptions/{event_name}/events",
     *      tags={"Payment Webhooks"},
     *      security={{"bearerAuth":{}}},
     *      summary="List the messages sent for an event",
     *      description="O status é o da entrega à nossa URL, não o do pagamento.",
     *      @OA\Parameter(name="event_name", in="path", required=true, @OA\Schema(type="string", example="APPROVED_TRANSACTIONS")),
     *      @OA\Parameter(name="notification_id", in="query", required=false, @OA\Schema(type="string", format="uuid")),
     *      @OA\Parameter(name="payment_id", in="query", required=false, @OA\Schema(type="string", format="uuid")),
     *      @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string", enum={"pending","success","failure"})),
     *      @OA\Parameter(name="start_date", in="query", required=false, @OA\Schema(type="string", format="date")),
     *      @OA\Parameter(name="end_date", in="query", required=false, @OA\Schema(type="string", format="date")),
     *      @OA\Parameter(name="limit", in="query", required=false, @OA\Schema(type="integer", maximum=1000)),
     *      @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *      @OA\Parameter(name="sort", in="query", required=false, @OA\Schema(type="string", example="updated_at")),
     *      @OA\Parameter(name="sort_type", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="notifications", type="array", @OA\Items(type="object"))
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getListAllSubscriptions(PaymentWebhookListAllSubscriptionsRequest $request): PaymentWebhookResource{
        $this->validateHeaders($request);
        $dtoService = PaymentWebhookServiceDTO::fromArray($request->validated());

        return new PaymentWebhookResource($this->service->getListAllSubscriptions($dtoService));
    }

    /**
     * @OA\Patch(
     *      path="/api/payments-webhooks/subscriptions/{event_name}/events/{event_id}",
     *      tags={"Payment Webhooks"},
     *      security={{"bearerAuth":{}}},
     *      summary="Ask Getnet to resend a message",
     *      description="Se a idempotency_key não vier, é gerada uma.",
     *      @OA\Parameter(name="event_name", in="path", required=true, @OA\Schema(type="string", example="APPROVED_TRANSACTIONS")),
     *      @OA\Parameter(name="event_id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"payment_id","status"},
     *          @OA\Property(property="payment_id", type="string", format="uuid"),
     *          @OA\Property(property="status", type="string", example="APPROVED"),
     *          @OA\Property(property="idempotency_key", type="string", format="uuid")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="notification", type="object", description="Mensagem reenviada")
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function resendNotificationEvent(PaymentWebhookResendNotificationRequest $request): PaymentWebhookResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentWebhookServiceDTO::fromArray($request->validated());

        return new PaymentWebhookResource($this->service->resendNotificationEvent($dtoService));
    }
}
