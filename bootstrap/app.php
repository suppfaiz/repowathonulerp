<?php

use App\Modules\CoreSystem\Http\Middleware\EnsureAccountIsActive;
use App\Modules\CoreSystem\Http\Middleware\EnsureMfaVerified;
use App\Modules\CoreSystem\Http\Middleware\EnsurePasswordChanged;
use App\Modules\CoreSystem\Http\Middleware\RequireProductionOrigin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(RequireProductionOrigin::class);
        $middleware->alias([
            'verified.active' => EnsureAccountIsActive::class,
            'mfa.verified' => EnsureMfaVerified::class,
            'force.password.change' => EnsurePasswordChanged::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['temporary_password', 'email_code']);
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! app()->isProduction() || config('app.debug')) {
                return null;
            }

            if ($e instanceof HttpExceptionInterface || $e instanceof ValidationException || $e instanceof AuthenticationException) {
                return null;
            }

            $reference = (string) Str::ulid();
            logger()->error("Unhandled exception [{$reference}]: {$e->getMessage()}", [
                'reference' => $reference,
                'exception' => get_class($e),
                'route' => $request->route()?->getName(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Terjadi kesalahan internal pada server.',
                    'reference' => $reference,
                ], 500);
            }

            return response()->view('errors.500-safe', ['reference' => $reference], 500);
        });
    })->create();
