<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\WajibGantiPassword;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Percaya proxy hanya di Vercel, dan hanya peer langsungnya
        // (REMOTE_ADDR = edge Vercel). Dengan begitu X-Forwarded-For
        // palsu dari klien tidak dipercaya: IP klien yang dipakai
        // adalah entri yang ditambahkan edge Vercel, bukan kiriman
        // klien. Di luar Vercel (lokal) tidak ada proxy yang dipercaya.
        $diVercel = getenv('VERCEL') || isset($_SERVER['VERCEL']) || isset($_ENV['VERCEL']);
        if ($diVercel && ! empty($_SERVER['REMOTE_ADDR'])) {
            $middleware->trustProxies(at: $_SERVER['REMOTE_ADDR']);
        }
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'wajib-ganti-password' => WajibGantiPassword::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $e) {
            error_log('[spensa-exception] '.get_class($e).' code='.(string) $e->getCode().' message='.$e->getMessage());
        });
        // Di produksi pengguna tidak boleh melihat detail teknis error
        // (stack trace, struktur database, header permintaan), apa pun
        // setelan debug di server. Detail tetap tercatat di log aplikasi.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! app()->environment('production') || $request->expectsJson()) {
                return null;
            }
            if ($e instanceof TokenMismatchException
                || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 419)) {
                // Halaman lama (dibuka sebelum deploy/rotasi kunci) membawa
                // token sesi lama: jangan tampilkan 419 mentah, arahkan
                // kembali ke login dengan pesan yang dipahami pengguna.
                return redirect()->route('login')
                    ->withErrors(['username' => 'Sesi kedaluwarsa karena halaman sudah lama terbuka. Silakan masuk lagi.'])
                    ->withInput($request->except('password', '_token'));
            }
            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
                if ($status === 404) {
                    return response()->view('errors.404', [], 404);
                }
                if ($status < 500) {
                    return null;
                }
            }
            if ($e instanceof ValidationException
                || $e instanceof AuthenticationException) {
                return null;
            }

            return response()->view('errors.500', [], 500);
        });
    })->create();

if ($storagePath = env('LARAVEL_STORAGE_PATH', getenv('LARAVEL_STORAGE_PATH'))) {
    $app->useStoragePath($storagePath);
}

return $app;
