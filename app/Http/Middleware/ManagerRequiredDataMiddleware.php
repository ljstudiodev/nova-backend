<?php

namespace App\Http\Middleware;

use App\Enums\RoleNames;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManagerRequiredDataMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->hasRole(RoleNames::MANAGER->value) && !$request->user()->customer_id){
            throw new  AuthorizationException('Manager must has Customer.');
        }

        return $next($request);
    }
}
