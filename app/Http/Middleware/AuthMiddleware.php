<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            throw new UnauthorizedHttpException('Unauthorized', 'User Not Authorized');

        }

        $changedAt = Auth::user()->password_changed_at;

        if ($changedAt && Auth::payload()->get('iat') < $changedAt->timestamp) {
            throw new UnauthorizedHttpException('Unauthorized', 'Session expired');
        }

        return $next($request);
    }
}
