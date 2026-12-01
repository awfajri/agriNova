<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar untuk seluruh respons.
 *
 * X-Frame-Options + frame-ancestors menutup clickjacking (pertahanan berlapis —
 * cookie sesi sudah SameSite=Lax). HSTS hanya dikirim di atas HTTPS.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'");
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Sembunyikan versi PHP. expose_php menambahkan X-Powered-By di level SAPI,
        // bukan lewat objek Response, jadi membuangnya dari header bag saja tidak cukup —
        // header_remove() yang benar-benar menghapusnya dari respons yang dikirim.
        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        // HSTS dikirim saat request sudah HTTPS, ATAU saat aplikasi berjalan di produksi.
        // Di belakang proxy platform (Railway), koneksi ke PHP datang sebagai HTTP sehingga
        // $request->secure() bernilai false walaupun pengunjung memakai HTTPS. Tanpa cabang
        // produksi ini, HSTS tidak akan pernah terkirim di deployment yang sebenarnya.
        // Browser mengabaikan HSTS pada respons HTTP, jadi mengirimnya di sini aman.
        if ($request->secure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
