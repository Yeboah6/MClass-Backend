<?php

use App\Http\Middleware\EnsureBranchAccess;
use App\Http\Middleware\EnsureInstitutionAccess;
use App\Http\Middleware\EnsurePermission;
use App\Support\Api\ApiResponse;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias([
            'institution.access' => EnsureInstitutionAccess::class,
            'branch.access' => EnsureBranchAccess::class,
            'permission' => EnsurePermission::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : '/login',
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                return ApiResponse::validation($exception->errors());
            }

            if ($exception instanceof AuthenticationException) {
                return ApiResponse::error('Authentication is required.', 401);
            }

            if ($exception instanceof AuthorizationException) {
                app(AuditLogger::class)->log(
                    action: 'auth.authorization.denied',
                    actor: $request->user(),
                    request: $request,
                    severity: 'warning',
                );

                return ApiResponse::error('You are not authorized to perform this action.', 403);
            }

            if ($exception instanceof ModelNotFoundException ||
                $exception instanceof NotFoundHttpException) {
                return ApiResponse::error('The requested resource could not be found.', 404);
            }

            if ($exception instanceof MethodNotAllowedHttpException) {
                return ApiResponse::error('The requested HTTP method is not allowed.', 405);
            }

            if ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();

                return ApiResponse::error(
                    match ($status) {
                        400 => 'The request is invalid.',
                        409 => 'The request conflicts with the current resource state.',
                        410 => 'The requested resource is no longer available.',
                        429 => 'Too many requests. Please try again later.',
                        default => 'The request could not be completed.',
                    },
                    $status,
                );
            }

            return ApiResponse::error('An unexpected error occurred.', 500);
        });
    })->create();
