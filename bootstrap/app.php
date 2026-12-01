<?php

use App\Http\Middleware\EnsureAdminAuthentication;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('orders:release-expired-stock')->hourly();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // Di belakang proxy Railway, alamat peer TCP adalah proxy, bukan pengunjung.
        // Tanpa ini $request->ip() berganti-ganti tiap koneksi, kunci rate limit ikut
        // berganti, dan hitungannya tidak pernah menumpuk — throttle jadi tidak bekerja.
        // Jangan pakai '*' di sini: itu menerima X-Forwarded-For dari siapa pun, dan
        // penyerang tinggal mengganti-ganti header itu untuk melewati throttle.
        $middleware->trustProxies(at: array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'))
        ))));

        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'admin' => EnsureAdminAuthentication::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('auth.login'));
        $middleware->validateCsrfTokens(except: [
            'payments/midtrans/notification',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();