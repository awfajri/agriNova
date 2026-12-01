<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_basic_security_headers_are_sent(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('frame-ancestors', $response->headers->get('Content-Security-Policy'));
    }

    public function test_headers_are_present_on_error_and_redirect_responses(): void
    {
        $redirect = $this->get(route('registrations.show', ['pelatihan', 'TRN-000000-ZZZZZZ']));
        $redirect->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $notFound = $this->get('/halaman-yang-tidak-ada');
        $notFound->assertStatus(404);
        $notFound->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_php_version_banner_is_not_sent(): void
    {
        // expose_php menambahkan X-Powered-By di level SAPI. Middleware membuangnya
        // supaya versi PHP tidak terbaca publik dan tidak memandu pemilihan exploit.
        $this->get('/')->assertHeaderMissing('X-Powered-By');
        $this->get('/admin/login')->assertHeaderMissing('X-Powered-By');
    }

    public function test_hsts_is_not_sent_on_plain_http_in_local(): void
    {
        $response = $this->get('/');

        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_sent_in_production_even_behind_a_proxy(): void
    {
        // Di belakang proxy platform, koneksi ke PHP tetap HTTP sehingga $request->secure()
        // bernilai false. HSTS harus tetap dikirim saat APP_ENV=production.
        $this->app->detectEnvironment(fn () => 'production');

        $response = $this->get('/');

        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }
}
