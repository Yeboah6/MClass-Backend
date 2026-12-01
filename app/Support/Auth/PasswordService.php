<?php

namespace App\Support\Auth;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class PasswordService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function change(User $user, string $currentPassword, string $password, Request $request): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => false,
        ])->save();

        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        DB::table('sessions')
            ->where('user_id', $user->getKey())
            ->when($sessionId !== null, fn ($query) => $query->where('id', '!=', $sessionId))
            ->delete();

        $this->auditLogger->log(
            action: 'auth.password.changed',
            actor: $user,
            subject: $user,
            request: $request,
        );
    }

    public function forgot(string $email, Request $request): void
    {
        $key = 'password-reset:'.hash('sha256', mb_strtolower(trim($email))).':'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw new TooManyRequestsHttpException(
                retryAfter: RateLimiter::availableIn($key),
                message: 'Too many password reset requests. Please try again later.',
            );
        }

        RateLimiter::hit($key, 60);
        Password::sendResetLink(['email' => mb_strtolower(trim($email))]);
    }

    public function reset(string $email, string $token, string $password, Request $request): void
    {
        $status = Password::reset(
            [
                'email' => mb_strtolower(trim($email)),
                'token' => $token,
                'password' => $password,
                'password_confirmation' => $password,
            ],
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                ])->save();

                DB::table('sessions')
                    ->where('user_id', $user->getKey())
                    ->delete();

                $this->auditLogger->log(
                    action: 'auth.password.reset',
                    actor: $user,
                    subject: $user,
                    request: $request,
                );
            },
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        Auth::forgetGuards();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
