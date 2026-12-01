<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBranchAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $branch = $request->route('branch');

        if ($branch instanceof Branch) {
            $branchId = $branch->getKey();
        } elseif (is_numeric($branch)) {
            $branchId = (int) $branch;
        } else {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null ||
            ! TenantContext::for($user)->canAccessBranch($branchId)) {
            throw new AuthorizationException;
        }

        return $next($request);
    }
}
