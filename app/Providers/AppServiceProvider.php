<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Batas percobaan login admin. Kunci utamanya email, bukan IP: di belakang
        // proxy alamat IP bisa berganti tiap koneksi, dan kalau IP dijadikan kunci
        // tunggal hitungannya tidak pernah menumpuk sehingga batasnya tidak pernah
        // tercapai. Email tidak bisa dipalsukan tanpa tahu alamat yang dituju.
        RateLimiter::for('admin-login', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by('email:'.$email),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });
    }
}
