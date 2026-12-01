<?php

namespace App\Support\Auth;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class AuthenticationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function login(string $login, string $password, Request $request): User
    {
        $key = $this->loginThrottleKey($login, $request);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw new TooManyRequestsHttpException(
                retryAfter: RateLimiter::availableIn($key),
                message: 'Too many login attempts. Please try again later.',
            );
        }

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();

        $validCredentials = $user !== null
            && ! $user->trashed()
            && Hash::check($password, $user->password);

        if (! $validCredentials) {
            RateLimiter::hit($key, 60);
            $this->auditLogger->log(
                action: 'auth.login.failed',
                request: $request,
                metadata: ['login_type' => str_contains($login, '@') ? 'email' : 'username'],
                severity: 'warning',
            );

            throw ValidationException::withMessages([
                'login' => ['The supplied credentials are invalid.'],
            ]);
        }

        $accountUnavailable = $user->status !== 'active'
            || ($user->account_locked_until !== null && $user->account_locked_until->isFuture());

        if ($accountUnavailable) {
            RateLimiter::hit($key, 60);
            $this->auditLogger->log(
                action: 'auth.login.failed',
                actor: $user,
                subject: $user,
                request: $request,
                metadata: ['reason' => 'account_unavailable'],
                severity: 'warning',
            );

            throw ValidationException::withMessages([
                'login' => ['The supplied credentials are invalid.'],
            ]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_seen_at' => now(),
        ])->save();

        RateLimiter::clear($key);

        $this->auditLogger->log(
            action: 'auth.login.succeeded',
            actor: $user,
            subject: $user,
            request: $request,
        );

        return $user->fresh([
            'institutions',
            'branches',
            'roles.permissions',
            'staffProfile',
        ]);
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->auditLogger->log(
                action: 'auth.logout.succeeded',
                actor: $user,
                subject: $user,
                request: $request,
            );
        }

        Auth::guard('web')->logout();
        Auth::forgetGuards();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->setUserResolver(fn (): null => null);
    }

    private function loginThrottleKey(string $login, Request $request): string
    {
        return 'login:'.hash('sha256', mb_strtolower(trim($login))).':'.$request->ip();
    }
}
