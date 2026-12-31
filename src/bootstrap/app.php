<?php

use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'tenant.active' => EnsureTenantIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $renderDatabaseOutage = function (Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi.',
                ], 503);
            }

            return response()->view('errors.503', [], 503);
        };

        $exceptions->render(function (PDOException $e, Request $request) use ($renderDatabaseOutage) {
            if (! app()->hasDebugModeEnabled()) {
                return $renderDatabaseOutage($request);
            }
        });

        $exceptions->render(function (QueryException $e, Request $request) use ($renderDatabaseOutage) {
            $connectionCodes = ['2002', '2003', '2006', '2013', '1040', '1045', 'HY000'];
            $isConnectionFailure = in_array((string) $e->getCode(), $connectionCodes, true)
                || str_contains(strtolower($e->getMessage()), 'connection refused')
                || str_contains(strtolower($e->getMessage()), 'server has gone away')
                || str_contains(strtolower($e->getMessage()), 'name does not resolve')
                || str_contains(strtolower($e->getMessage()), 'temporary failure in name resolution');

            if ($isConnectionFailure && ! app()->hasDebugModeEnabled()) {
                return $renderDatabaseOutage($request);
            }
        });
    })->create();
