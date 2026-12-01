<?php

namespace App\Http\Middleware;

use App\Models\Institution;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstitutionAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $institution = $request->route('institution');

        if ($institution instanceof Institution) {
            $institutionId = $institution->getKey();
        } elseif (is_numeric($institution)) {
            $institutionId = (int) $institution;
        } else {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null ||
            ! TenantContext::for($user)->canAccessInstitution($institutionId)) {
            throw new AuthorizationException;
        }

        return $next($request);
    }
}
