<?php

use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Http\Middleware\AdminInactivityTimeout;
use App\Http\Middleware\CaptureReferralMiddleware;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            CaptureReferralMiddleware::class,
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'permission' => EnsurePermission::class,
            'admin.idle' => AdminInactivityTimeout::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (BusinessRuleException $exception, Request $request) {
            Log::warning('Business rule exception', [
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
                'context' => $exception->context,
                'url' => $request->fullUrl(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => $exception->errorCode,
                    'message' => $exception->getMessage(),
                    'context' => $exception->context,
                ], $exception->statusCode);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['business_rule' => $exception->getMessage()])
                ->with('toast', [
                    'type' => 'error',
                    'message' => $exception->getMessage(),
                ]);
        });

        $exceptions->render(function (UnauthorizedActionException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => $exception->errorCode,
                    'message' => $exception->getMessage(),
                ], 403);
            }

            return response()->view('errors.403', [
                'message' => $exception->getMessage(),
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'RESOURCE_NOT_FOUND',
                    'message' => 'The requested resource could not be found.',
                ], 404);
            }

            return null;
        });
    })->create();
