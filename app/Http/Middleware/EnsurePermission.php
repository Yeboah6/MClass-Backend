<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $permission = $request->route()->parameter('permission');
        $required = func_num_args() > 2 ? func_get_arg(2) : $permission;

        $user = $request->user();
        if ($user === null || ! $user->hasPermission((string) $required)) {
            throw new AuthorizationException;
        }

        return $next($request);
    }
}
