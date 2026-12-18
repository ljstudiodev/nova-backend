<?php

namespace App\Http\Controllers\Implementation\Auth;

use App\DTO\Service\User\UserServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SocialCompleteRegistrationRequest;
use App\Http\Requests\Auth\SocialExchangeRequest;
use App\Http\Resources\AuthResource;
use App\Services\Contracts\SocialAuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Login social (Google e Microsoft). {provider} = google | microsoft (restrito na rota).
 */
class SocialAuthController extends Controller
{
    public function __construct(private SocialAuthServiceInterface $socialAuthService){}

    /**
     * @OA\Get(
     *      path="/api/auth/{provider}/redirect",
     *      tags={"Auth"},
     *      summary="Start social login (google | microsoft)",
     *      description="Navegação do navegador (não é chamada XHR): redireciona para o consentimento do provider.",
     *      @OA\Parameter(name="provider", in="path", required=true, @OA\Schema(type="string", enum={"google","microsoft"})),
     *      @OA\Response(response=302, description="Redirect to the provider")
     * )
     */
    public function redirect(string $provider): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        return $this->socialAuthService->redirect($provider);
    }

    /**
     * @OA\Get(
     *      path="/api/auth/{provider}/callback",
     *      tags={"Auth"},
     *      summary="Social login OAuth callback",
     *      description="Chamado pelo provider. Redireciona ao frontend em `{FRONTEND_URL}/auth/{provider}/callback?code=...` (código de uso único válido por 60s) ou `?error=...` (access_denied, email_not_verified, email_not_available, ambiguous_account, account_exists, provider_failed).",
     *      @OA\Parameter(name="provider", in="path", required=true, @OA\Schema(type="string", enum={"google","microsoft"})),
     *      @OA\Response(response=302, description="Redirect to the frontend")
     * )
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        $frontend = rtrim(config('app.frontend_url'), '/') . "/auth/$provider/callback";

        if ($request->filled('error')) {
            return redirect()->away($frontend . '?' . http_build_query(['error' => 'access_denied']));
        }

        $state = $request->query('state');

        // Vínculo iniciado por um usuário logado (startLink): devolve link_code em vez de code
        if (is_string($state) && $this->socialAuthService->hasLinkIntent($state)) {
            try {
                $linkCode = $this->socialAuthService->handleLinkCallback($provider, $state);
            } catch (\DomainException $e) {
                return redirect()->away($frontend . '?' . http_build_query(['error' => $e->getMessage()]));
            } catch (\Throwable $e) {
                Log::warning("Social OAuth link callback failed ($provider)", ['exception' => $e->getMessage()]);
                return redirect()->away($frontend . '?' . http_build_query(['error' => 'provider_failed']));
            }

            return redirect()->away($frontend . '?' . http_build_query(['link_code' => $linkCode]));
        }

        try {
            $code = $this->socialAuthService->handleCallback($provider);
        } catch (\DomainException $e) {
            return redirect()->away($frontend . '?' . http_build_query(['error' => $e->getMessage()]));
        } catch (\Throwable $e) {
            Log::warning("Social OAuth callback failed ($provider)", ['exception' => $e->getMessage()]);
            return redirect()->away($frontend . '?' . http_build_query(['error' => 'provider_failed']));
        }

        return redirect()->away($frontend . '?' . http_build_query(['code' => $code]));
    }

    /**
     * @OA\Post(
     *      path="/api/auth/{provider}/exchange",
     *      tags={"Auth"},
     *      summary="Exchange the one-time social login code",
     *      description="Troca o `code` recebido no redirect do frontend. `status=authenticated` traz o JWT; `status=registration_required` traz o `registration_token` (15 min) para concluir o cadastro em /auth/{provider}/complete.",
     *      @OA\Parameter(name="provider", in="path", required=true, @OA\Schema(type="string", enum={"google","microsoft"})),
     *      @OA\RequestBody(required=true, @OA\JsonContent(required={"code"}, @OA\Property(property="code", type="string"))),
     *      @OA\Response(
     *          response=200,
     *          description="Authenticated or registration required",
     *          @OA\JsonContent(
     *              @OA\Property(property="status", type="string", example="authenticated"),
     *              @OA\Property(property="access_token", type="string"),
     *              @OA\Property(property="token_type", type="string", example="bearer"),
     *              @OA\Property(property="expires_in", type="integer", example=3600),
     *              @OA\Property(property="registration_token", type="string", description="Only when status=registration_required"),
     *              @OA\Property(property="name", type="string"),
     *              @OA\Property(property="email", type="string")
     *          )
     *      ),
     *      @OA\Response(response=401, description="Invalid or expired code"),
     *      @OA\Response(response=422, description="Validation error")
     * )
     */
    public function exchange(SocialExchangeRequest $request, string $provider): JsonResponse
    {
        $this->validateHeaders($request);

        $result = $this->socialAuthService->exchange($request->validated('code'));

        if ($result['status'] === 'authenticated') {
            return response()->json(['data' => ['status' => 'authenticated'] + (new AuthResource($result['auth']))->resolve()]);
        }

        return response()->json(['data' => $result]);
    }

    /**
     * @OA\Post(
     *      path="/api/auth/{provider}/link",
     *      tags={"Auth"},
     *      security={{"bearerAuth":{}}},
     *      summary="Start linking a social account to the authenticated user",
     *      description="Devolve a `url` do provider; o frontend deve navegar até ela. O callback volta ao frontend em `/auth/{provider}/callback?link_code=...` (ou `?error=account_already_linked|provider_already_linked|link_invalid|provider_failed`). Nada é vinculado até /auth/{provider}/link/confirm.",
     *      @OA\Parameter(name="provider", in="path", required=true, @OA\Schema(type="string", enum={"google","microsoft"})),
     *      @OA\Response(response=200, description="Provider URL", @OA\JsonContent(@OA\Property(property="url", type="string"))),
     *      @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function startLink(Request $request, string $provider): JsonResponse
    {
        $this->validateHeaders($request);

        return response()->json(['data' => ['url' => $this->socialAuthService->startLink(Auth::user(), $provider)]]);
    }

    /**
     * @OA\Post(
     *      path="/api/auth/{provider}/link/confirm",
     *      tags={"Auth"},
     *      security={{"bearerAuth":{}}},
     *      summary="Confirm linking a social account",
     *      description="Troca o `link_code` (60s, uso único). O usuário autenticado precisa ser o mesmo que iniciou o vínculo.",
     *      @OA\Parameter(name="provider", in="path", required=true, @OA\Schema(type="string", enum={"google","microsoft"})),
     *      @OA\RequestBody(required=true, @OA\JsonContent(required={"code"}, @OA\Property(property="code", type="string", description="O link_code do redirect"))),
     *      @OA\Response(response=200, description="Linked", @OA\JsonContent(@OA\Property(property="message", type="string", example="Account linked successfully."))),
     *      @OA\Response(response=401, description="Invalid or expired code"),
     *      @OA\Response(response=403, description="The link was started by another user"),
     *      @OA\Response(response=422, description="account_already_linked | provider_already_linked")
     * )
     */
    public function confirmLink(SocialExchangeRequest $request, string $provider): JsonResponse
    {
        $this->validateHeaders($request);

        $this->socialAuthService->confirmLink(Auth::user(), $provider, $request->validated('code'));

        return response()->json(['message' => 'Account linked successfully.']);
    }

    /**
     * @OA\Post(
     *      path="/api/auth/{provider}/complete",
     *      tags={"Auth"},
     *      summary="Complete the registration of a social login user",
     *      description="Nome e e-mail vêm do provider. Cria um Student e devolve o JWT. Google: e-mail já verificado. Microsoft: e-mail não verificado, segue o fluxo normal de verificação por e-mail.",
     *      @OA\Parameter(name="provider", in="path", required=true, @OA\Schema(type="string", enum={"google","microsoft"})),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"registration_token", "user_doc", "tenant_id"},
     *              @OA\Property(property="registration_token", type="string"),
     *              @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *              @OA\Property(property="tenant_id", type="integer", example=1),
     *              @OA\Property(property="customer_id", type="integer", example=1, description="Precisa pertencer ao tenant_id"),
     *              @OA\Property(property="phone", type="string", example="5511999999999")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Registered and authenticated",
     *          @OA\JsonContent(
     *              @OA\Property(property="access_token", type="string"),
     *              @OA\Property(property="token_type", type="string", example="bearer"),
     *              @OA\Property(property="expires_in", type="integer", example=3600)
     *          )
     *      ),
     *      @OA\Response(response=401, description="Invalid or expired registration token"),
     *      @OA\Response(response=422, description="Validation error")
     * )
     */
    public function complete(SocialCompleteRegistrationRequest $request, string $provider): AuthResource
    {
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = UserServiceDTO::fromArray($validated);

        return new AuthResource($this->socialAuthService->completeRegistration($validated['registration_token'], $dto));
    }
}
