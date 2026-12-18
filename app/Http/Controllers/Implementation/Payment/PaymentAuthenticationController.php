<?php

namespace App\Http\Controllers\Implementation\Payment;

use App\DTO\Service\PaymentAuthenticationServiceDTO;
use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentAuthentication\PaymentContinue3DSRequest;
use App\Http\Requests\PaymentAuthentication\PaymentInit3DSRequest;
use App\Http\Requests\PaymentAuthentication\PaymentValidate3DSRequest;
use App\Http\Resources\PaymentAuthenticationResource;
use App\Services\Contracts\Payment\PaymentAuthenticationServiceInterface;

class PaymentAuthenticationController extends Controller
{
    /**
     * Chaves de enum que o PaymentServiceDTO::fromArray() sempre tenta resolver via tryFrom().
     * Garantimos que existam (vazias se ausentes) para que tryFrom('') retorne null sem erro.
     */
    private PaymentAuthenticationServiceInterface $paymentAuthenticationService;
    public function __construct(PaymentAuthenticationServiceInterface $paymentAuthenticationService){
        $this->paymentAuthenticationService = $paymentAuthenticationService;
    }



    /**
     * @OA\Post(
     *      path="/api/payments-authentication/init3DS",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Start the 3DS authentication of a card payment",
     *      description="Primeiro passo do cartão. O valor vem do preço do curso e o cartão é tokenizado na Getnet sem ser gravado. Cancela a tentativa pendente anterior do mesmo usuário e curso, cria o pagamento PENDING e devolve o md usado nos próximos passos. Só Admin e Developer informam o user_id.",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"course_id","payment_method","card_number","card_expiration_month","card_expiration_year","card_security_code"},
     *          @OA\Property(property="course_id", type="integer", example=1),
     *          @OA\Property(property="user_id", type="integer", example=1, description="Só Admin e Developer; os demais usam o próprio usuário"),
     *          @OA\Property(property="payment_method", type="string", enum={"CREDIT","DEBIT","CREDIT_PRE_AUTHORIZATION"}, example="CREDIT"),
     *          @OA\Property(property="card_number", type="string", example="4111111111111111"),
     *          @OA\Property(property="card_expiration_month", type="string", example="12"),
     *          @OA\Property(property="card_expiration_year", type="string", example="30"),
     *          @OA\Property(property="card_security_code", type="string", example="123"),
     *          @OA\Property(property="billing_address", type="object", description="Endereço de cobrança, opcional")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="payment_id", type="integer", example=10),
     *          @OA\Property(property="md", type="string", format="uuid", example="9c1d2b8e-3f4a-4c55-8d0e-2a7b6f1e9a10"),
     *          @OA\Property(property="status", type="string", enum={"Authenticated","Denied","Pending","Pending Challenge","Pending Enrolment Continue"}, example="Pending"),
     *          @OA\Property(property="tds_method_content", type="string", nullable=true, description="Conteúdo do método 3DS que o front executa no navegador"),
     *          @OA\Property(property="redirect_html_template", type="string", nullable=true, description="HTML de redirecionamento ao banco emissor"),
     *          @OA\Property(property="acs_redirect_form", type="object", nullable=true, description="Formulário do desafio do banco: action_url, method, creq e threeDSSessionData")
     *      ))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Authentication is not in the expected state"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function init3DS(PaymentInit3DSRequest $request): PaymentAuthenticationResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentAuthenticationServiceDTO::fromArray($request->validated());
        $payment = $this->paymentAuthenticationService->init3DS($dtoService);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->payment_id
        ]);
        return new PaymentAuthenticationResource($payment);
    }

    /**
     * @OA\Post(
     *      path="/api/payments-authentication/continue3DS",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Continue the 3DS authentication",
     *      description="Segundo passo. Só o dono da tentativa (ou Admin e Developer) continua; a autenticação precisa estar pendente. Se o banco exigir desafio, a resposta traz o formulário ou o HTML de redirecionamento.",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"md"},
     *          @OA\Property(property="md", type="string", format="uuid", example="9c1d2b8e-3f4a-4c55-8d0e-2a7b6f1e9a10", description="Identificador devolvido pelo init3DS")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="payment_id", type="integer", example=10),
     *          @OA\Property(property="md", type="string", format="uuid", example="9c1d2b8e-3f4a-4c55-8d0e-2a7b6f1e9a10"),
     *          @OA\Property(property="status", type="string", enum={"Authenticated","Denied","Pending","Pending Challenge","Pending Enrolment Continue"}, example="Pending"),
     *          @OA\Property(property="tds_method_content", type="string", nullable=true, description="Conteúdo do método 3DS que o front executa no navegador"),
     *          @OA\Property(property="redirect_html_template", type="string", nullable=true, description="HTML de redirecionamento ao banco emissor"),
     *          @OA\Property(property="acs_redirect_form", type="object", nullable=true, description="Formulário do desafio do banco: action_url, method, creq e threeDSSessionData")
     *      ))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Authentication is not in the expected state"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Authentication not found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function continue3DS(PaymentContinue3DSRequest $request): PaymentAuthenticationResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentAuthenticationServiceDTO::fromArray($request->validated());
        $payment = $this->paymentAuthenticationService->continue3DS($dtoService);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->payment_id
        ]);
        return new PaymentAuthenticationResource($payment);
    }

    /**
     * @OA\Post(
     *      path="/api/payments-authentication/validate3DS",
     *      tags={"Payments"},
     *      security={{"bearerAuth":{}}},
     *      summary="Validate the 3DS authentication",
     *      description="Último passo, depois do desafio. Quando o status volta Authenticated, o md já pode ser enviado no payments/create. Se o banco negar, o pagamento fica DENIED.",
     *      @OA\RequestBody(required=true, @OA\JsonContent(
     *          required={"md","token"},
     *          @OA\Property(property="md", type="string", format="uuid", example="9c1d2b8e-3f4a-4c55-8d0e-2a7b6f1e9a10", description="Identificador devolvido pelo init3DS"),
     *          @OA\Property(property="token", type="string", description="Token devolvido pelo banco ao final do desafio")
     *      )),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(@OA\Property(property="data", type="object",
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="payment_id", type="integer", example=10),
     *          @OA\Property(property="md", type="string", format="uuid", example="9c1d2b8e-3f4a-4c55-8d0e-2a7b6f1e9a10"),
     *          @OA\Property(property="status", type="string", enum={"Authenticated","Denied","Pending","Pending Challenge","Pending Enrolment Continue"}, example="Pending"),
     *          @OA\Property(property="tds_method_content", type="string", nullable=true, description="Conteúdo do método 3DS que o front executa no navegador"),
     *          @OA\Property(property="redirect_html_template", type="string", nullable=true, description="HTML de redirecionamento ao banco emissor"),
     *          @OA\Property(property="acs_redirect_form", type="object", nullable=true, description="Formulário do desafio do banco: action_url, method, creq e threeDSSessionData")
     *      ))),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Authentication is not in the expected state"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Authentication not found"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function validate3DS(PaymentValidate3DSRequest $request): PaymentAuthenticationResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $dtoService = PaymentAuthenticationServiceDTO::fromArray($request->validated());
        $payment = $this->paymentAuthenticationService->validate3DS($dtoService);
        ActivityStoreEvent::dispatch([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => $request->ip(),
            'payment_id' => $payment->payment_id
        ]);
        return new PaymentAuthenticationResource($payment);
    }
}
