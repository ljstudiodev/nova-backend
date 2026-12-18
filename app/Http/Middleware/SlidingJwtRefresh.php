<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;

class SlidingJwtRefresh
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/refresh')) {
            try {
                JWTAuth::parseToken();
            } catch (TokenExpiredException $e) {
                return response()->json(['error' => 'Token is expired'], 401);
            } catch (TokenInvalidException $e) {
                return response()->json(['error' => 'Token is invalid'], 401);
            } catch (JWTException $e) {
                return response()->json(['error' => 'Token not provided'], 401);
            }
        }

        $response = $next($request);

        try {
            $payload = JWTAuth::getPayload();
            $expirationTime = $payload->get('exp');
            $timeLeft = $expirationTime - time();

            if ($timeLeft < 300) {
                try {
                    $newToken = JWTAuth::refresh(JWTAuth::getToken());
                    $response->headers->set('Authorization', "Bearer {$newToken}");
                    $response->headers->set('Access-Control-Expose-Headers', 'Authorization');
                } catch (\Exception $refreshError) {}
            }
        } catch (\Exception $e) {}

        return $response;
    }
}
