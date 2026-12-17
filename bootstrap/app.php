<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e) {
            error_log('[spensa-exception] '.get_class($e).' code='.(string) $e->getCode().' message='.$e->getMessage());
        });
        // Di produksi pengguna tidak boleh melihat detail teknis error
        // (stack trace, struktur database, header permintaan), apa pun
        // setelan debug di server. Detail tetap tercatat di log aplikasi.
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if (!app()->environment('production') || $request->expectsJson()) {
                return null;
            }
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                $status = $e->getStatusCode();
                if ($status === 404) {
                    return response()->view('errors.404', [], 404);
                }
                if ($status < 500) {
                    return null;
                }
            }
            if ($e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Illuminate\Session\TokenMismatchException) {
                return null;
            }
            return response()->view('errors.500', [], 500);
        });
    })->create();

if ($storagePath = env('LARAVEL_STORAGE_PATH', getenv('LARAVEL_STORAGE_PATH'))) {
    $app->useStoragePath($storagePath);
}

return $app;
