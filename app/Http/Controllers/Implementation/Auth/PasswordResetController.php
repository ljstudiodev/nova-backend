<?php

namespace App\Http\Controllers\Implementation\Auth;

use App\DTO\Service\ResetPasswordServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendResetPasswordRequest;
use App\Services\Contracts\PasswordResetServiceInterface;

class PasswordResetController extends Controller
{
    private PasswordResetServiceInterface $passwordResetService;
    public function __construct(PasswordResetServiceInterface $passwordResetService){
        $this->passwordResetService = $passwordResetService;
    }

    /**
     * @param SendResetPasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     * @OA\Post(
     *      path="/api/forgot-password",
     *      tags={"Auth"},
     *      summary="Request a password reset link",
     *      description="Sends an email with a reset link when the account exists. The response is the same whether or not the email is registered.",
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
     *              @OA\Property(property="message", type="string", example="If the email is registered, we will send a link.")
     *          )
     *      ),
     *      @OA\Response(response=400, description="Malformed Request"),
     *      @OA\Response(response=422, description="Validation error - invalid or missing email"),
     *      @OA\Response(response=429, description="Too many attempts - try again later"),
     *      @OA\Response(response=500, description="Internal Server Error")
     * )
     */
    public function sendResetPassword(SendResetPasswordRequest $request){
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $this->passwordResetService->sendResetPassword(ResetPasswordServiceDTO::fromArray($request->validated()));
        return response()->json(['message' => "If the email is registered, we will send a link."]);
    }

    /**
     * @param ResetPasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     * @OA\Post(
     *      path="/api/reset-password",
     *      tags={"Auth"},
     *      summary="Reset the password using the token received by email",
     *      description="Tokens expire after 60 minutes and can be used only once. The client must send the user to the login screen afterwards.",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"token", "email", "password", "password_confirmation"},
     *              @OA\Property(property="token", type="string", example="b5d3f1c0a9e8d7c6b5a4f3e2d1c0b9a8"),
     *              @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *              @OA\Property(property="password", type="string", format="password", minLength=8, example="NewPass123"),
     *              @OA\Property(property="password_confirmation", type="string", format="password", example="NewPass123")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Password changed",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Password reset successfully.")
     *          )
     *      ),
     *      @OA\Response(response=400, description="Malformed Request"),
     *      @OA\Response(
     *          response=422,
     *          description="Validation error, or invalid/expired token",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Invalid or expired token.")
     *          )
     *      ),
     *      @OA\Response(response=429, description="Too many attempts - try again later"),
     *      @OA\Response(response=500, description="Internal Server Error")
     * )
     */
    public function resetPassword(ResetPasswordRequest $request){
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);
        $this->passwordResetService->resetPassword(ResetPasswordServiceDTO::fromArray($request->validated()));
        return response()->json(['message' => 'Password reset successfully.']);
    }
}
