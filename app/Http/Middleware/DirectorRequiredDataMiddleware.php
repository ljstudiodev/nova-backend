<?php

namespace App\Http\Middleware;

use App\Enums\RoleNames;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DirectorRequiredDataMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->hasRole(RoleNames::DIRECTOR->value) && !$request->user()->tenant_id){
            throw new  AuthorizationException('Director must has Tenant.');
        }

        return $next($request);
    }
}
