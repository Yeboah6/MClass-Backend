<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\Auth\AuthenticatedUserResource;
use App\Models\User;
use App\Support\Api\ApiResponse;
use App\Support\Audit\AuditLogger;
use App\Support\Auth\AuthenticationService;
use App\Support\Auth\PasswordService;
use App\Support\Tenant\InstitutionContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class AuthController extends Controller
{
    public function institutions(Request $request, InstitutionContextService $contextService): JsonResponse
    {
        return ApiResponse::success(
            $contextService->institutions($request->user())->map(fn ($institution) => [
                'id' => $institution->getKey(),
                'name' => $institution->name,
            ]),
            'Institutions retrieved.',
        );
    }

    public function branches(Request $request, InstitutionContextService $contextService): JsonResponse
    {
        $institutionId = (int) $request->integer('institution_id');
        if ($institutionId === 0) {
            $institutionId = (int) $request->session()->get('mclass.active_institution_id');
        }

        return ApiResponse::success(
            $contextService->branches($request->user(), $institutionId)->map(fn ($branch) => [
                'id' => $branch->getKey(),
                'name' => $branch->name,
                'institution_id' => $branch->institution_id,
            ]),
            'Branches retrieved.',
        );
    }

    public function setContext(Request $request, InstitutionContextService $contextService): JsonResponse
    {
        $validated = $request->validate([
            'institution_id' => ['required', 'integer', 'exists:institutions,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);
        $context = $contextService->setContext(
            $request->user(),
            (int) $validated['institution_id'],
            isset($validated['branch_id']) ? (int) $validated['branch_id'] : null,
            $request,
        );

        return ApiResponse::success($context, 'Active context updated.');
    }

    public function verifyEmail(Request $request, int $id, string $hash, AuditLogger $auditLogger): JsonResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403, 'The email verification link is invalid.');
        }

        if ($request->user()?->getKey() !== $user->getKey()) {
            abort(403, 'The email verification link does not belong to this account.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            $auditLogger->log(
                action: 'auth.email.verified',
                actor: $user,
                subject: $user,
                request: $request,
            );
        }

        return ApiResponse::success([
            'email_verified' => true,
            'email_verified_at' => $user->fresh()->email_verified_at,
        ], 'Email address verified.');
    }

    public function resendVerification(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return ApiResponse::success([
                'email_verified' => true,
            ], 'Email address is already verified.');
        }

        $key = 'email-verification:'.$user->getKey().':'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw new TooManyRequestsHttpException(
                retryAfter: RateLimiter::availableIn($key),
                message: 'Too many verification requests. Please try again later.',
            );
        }

        RateLimiter::hit($key, 60);
        $user->sendEmailVerificationNotification();
        $auditLogger->log(
            action: 'auth.email.verification_sent',
            actor: $user,
            subject: $user,
            request: $request,
        );

        return ApiResponse::success([
            'email_verified' => false,
        ], 'Verification email sent.');
    }

    public function changePassword(ChangePasswordRequest $request, PasswordService $passwordService): JsonResponse
    {
        $passwordService->change(
            user: $request->user(),
            currentPassword: (string) $request->validated('current_password'),
            password: (string) $request->validated('password'),
            request: $request,
        );

        return ApiResponse::success(null, 'Password changed successfully.');
    }

    public function forgotPassword(ForgotPasswordRequest $request, PasswordService $passwordService): JsonResponse
    {
        $passwordService->forgot((string) $request->validated('email'), $request);

        return ApiResponse::success(null, 'If the account exists, a password reset link has been sent.');
    }

    public function resetPassword(ResetPasswordRequest $request, PasswordService $passwordService): JsonResponse
    {
        $passwordService->reset(
            email: (string) $request->validated('email'),
            token: (string) $request->validated('token'),
            password: (string) $request->validated('password'),
            request: $request,
        );

        return ApiResponse::success(null, 'Password reset successfully.');
    }

    public function login(LoginRequest $request, AuthenticationService $authenticationService): JsonResponse
    {
        $user = $authenticationService->login(
            login: (string) $request->validated('login'),
            password: (string) $request->validated('password'),
            request: $request,
        );

        return ApiResponse::success(
            new AuthenticatedUserResource($user),
            'Login successful.',
        );
    }

    public function logout(Request $request, AuthenticationService $authenticationService): JsonResponse
    {
        $authenticationService->logout($request);

        return ApiResponse::success(
            null,
            'Logout successful.',
        );
    }

    public function me(Request $request): AuthenticatedUserResource
    {
        $user = $request->user()->fresh([
            'institutions',
            'branches',
            'roles.permissions',
            'staffProfile',
        ]);

        return new AuthenticatedUserResource($user);
    }

    public function status(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'authenticated' => $request->user() !== null,
        ], 'Authentication status retrieved.');
    }
}
