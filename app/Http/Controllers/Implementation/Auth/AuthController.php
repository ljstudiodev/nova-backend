<?php

namespace App\Http\Controllers\Implementation\Auth;

use App\DTO\Service\User\UserServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendVerificationRequest;
use App\Http\Resources\AuthResource;
use App\Http\Resources\UserResource;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Info(
 *     title="API Documentation",
 *     version="1.0.0",
 *     description="Documentação completa da API com autenticação JWT",
 *     @OA\Contact(
 *         email="contato@suaempresa.com",
 *         name="Suporte API"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://nova-backend.test",
 *     description="Servidor de Desenvolvimento Local"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Insira o token JWT obtido no endpoint /login. Não inclua a palavra 'Bearer', apenas o token."
 * )
 *
 * @OA\Tag(
 *     name="Auth",
 *     description="Endpoints de autenticação (Login, Register, Logout, Refresh)"
 * )
 */
class AuthController extends Controller
{
    private AuthServiceInterface $authService;
    public function __construct(AuthServiceInterface $authService){
        $this->authService = $authService;
    }

    /**
     * @param RegisterRequest $request
     * @return UserResource
     * @OA\Post (
     *     path="/api/register",
     *     tags={"Auth"},
     *     summary="Register new user endpoint",
     *     @OA\RequestBody(
     *        required=true,
     *        @OA\JsonContent(
     *           required={"name", "email", "password", "password_confirmation", "user_doc", "role", "tenant_id"},
     *           @OA\Property(property="name", type="string", example="Username"),
     *           @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *           @OA\Property(property="password", type="string", format="password", example="ABCD1234"),
     *           @OA\Property(property="password_confirmation", type="string", format="password", example="ABCD1234"),
     *           @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *           @OA\Property(property="phone", type="string", example="5511999999999"),
     *           @OA\Property(property="tenant_id", type="integer", example=1),
     *           @OA\Property(property="customer_id", type="integer", example=1, description="Precisa pertencer ao tenant_id"),
     *           @OA\Property(property="role", type="string", example="Admin")
     *        )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="name", type="string", example="Username"),
     *             @OA\Property(property="email", type="string", example="user@example.com"),
     *             @OA\Property(property="user_doc", type="string", example="999.999.999-99"),
     *             @OA\Property(property="phone", type="string", example="5511999999999"),
     *             @OA\Property(property="role", type="string", example="Admin")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad Request",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Malformed Request")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The email has already been taken.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Internal Server Error")
     *         )
     *     )
     * )
     */
    public function register(RegisterRequest $request): UserResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = UserServiceDTO::fromArray($validated);

        return (new UserResource($this->authService->register($dto)))->withContact();
    }

    /**
     * @param LoginRequest $request
     * @return AuthResource
     * @OA\Post (
     *      path="/api/login",
     *      tags={"Auth"},
     *      summary="Login user endpoint",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"email", "password"},
     *              @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *              @OA\Property(property="password", type="string", format="password", example="ABCD1234")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Login successful",
     *          @OA\JsonContent(
     *              @OA\Property(property="access_token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
     *              @OA\Property(property="token_type", type="string", example="bearer"),
     *              @OA\Property(property="expires_in", type="integer", example=3600)
     *          )
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Malformed Request")
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Invalid credentials")
     *          )
     *      ),
     *      @OA\Response(
     *          response=422,
     *          description="Validation Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="The email field is required.")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     * )
     */
    public function login(LoginRequest $request): AuthResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = UserServiceDTO::fromArray($validated);

        return new AuthResource($this->authService->login($dto));
    }

    /**
     * @param Request $request
     * @return UserResource
     * @OA\Post (
     *      path="/api/logout",
     *      tags={"Auth"},
     *      security={{"bearerAuth":{}}},
     *      summary="Logout user endpoint",
     *      @OA\Response(
     *          response=200,
     *          description="Logout successful",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Logged out successfully")
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Unauthenticated")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     * )
     */
    public function logout(Request $request): UserResource{
        $this->validateHeaders($request);

        return (new UserResource($this->authService->logout()))->withContact();
    }

    /**
     * @param Request $request
     * @return AuthResource
     * @OA\Post (
     *      path="/api/refresh",
     *      tags={"Auth"},
     *      security={{"bearerAuth":{}}},
     *      summary="Refresh authentication token endpoint",
     *      description="Invalidates the current token and issues a new one. The old token becomes unusable.",
     *      @OA\Response(
     *          response=200,
     *          description="Token refreshed successfully",
     *          @OA\JsonContent(
     *              @OA\Property(property="access_token", type="string", example="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."),
     *              @OA\Property(property="token_type", type="string", example="bearer"),
     *              @OA\Property(property="expires_in", type="integer", example=3600)
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized - Invalid or expired token",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Token refresh failed")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     * )
     */
    public function refresh(Request $request): AuthResource
    {
        $this->validateHeaders($request);
        return new AuthResource($this->authService->refresh());
    }

    /**
     * @param Request $request
     * @param int $id
     * @param string $hash
     * @return JsonResponse
     * @OA\Get(
     *      path="/api/email/verify/{id}/{hash}",
     *      tags={"Auth"},
     *      summary="Verify user email endpoint",
     *      description="Validates the signed link sent by email and marks the user email as verified. Public route: the URL must carry a valid `signature` and `expires` (generated by the verification email). Idempotent: an already verified email also returns 200.",
     *      @OA\Parameter(name="id", in="path", required=true, description="User ID", @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="hash", in="path", required=true, description="SHA-1 of the user email", @OA\Schema(type="string", example="b5d3f1c0a9e8d7c6b5a4f3e2d1c0b9a8f7e6d5c4")),
     *      @OA\Parameter(name="expires", in="query", required=true, description="Link expiration timestamp", @OA\Schema(type="integer", example=1767225600)),
     *      @OA\Parameter(name="signature", in="query", required=true, description="Link signature", @OA\Schema(type="string")),
     *      @OA\Response(
     *          response=200,
     *          description="Email verified successfully (or already verified)",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Email verified successfully.")
     *          )
     *      ),
     *      @OA\Response(response=403, description="Invalid, tampered or expired signature, or hash does not match the user email"),
     *      @OA\Response(response=404, description="User not found"),
     *      @OA\Response(response=500, description="Internal Server Error")
     * )
     */
    public function verify(Request $request, int $id, string $hash): JsonResponse{
        $this->validateHeaders($request);
        $this->authService->verify($id, $hash);
        return response()->json(['message' => 'Email verified successfully.']);
    }

    /**
     * @param ResendVerificationRequest $request
     * @return JsonResponse
     * @OA\Post(
     *      path="/api/email/resend",
     *      tags={"Auth"},
     *      summary="Resend email verification link endpoint",
     *      description="Public route, rate limited. Always returns the same 200 response, whether the email exists, is unknown or is already verified, so registered emails cannot be discovered. The link is only sent to existing users with an unverified email.",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"email"},
     *              @OA\Property(property="email", type="string", format="email", example="user@example.com")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Request accepted",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="If the email is registered and not verified, we will send a new link.")
     *          )
     *      ),
     *      @OA\Response(response=422, description="Validation error - invalid or missing email"),
     *      @OA\Response(response=429, description="Too many attempts - try again later"),
     *      @OA\Response(response=500, description="Internal Server Error")
     * )
     */
    public function resend(ResendVerificationRequest $request): JsonResponse{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $this->authService->resendVerification(UserServiceDTO::fromArray($request->validated()));
        return response()->json(['message' => 'If the email is registered and not verified, we will send a new link.']);
    }
}
