<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    private function setAdminCredentials(string $password): void
    {
        config([
            'admin.email' => 'admin@test.local',
            'admin.password_hash' => Hash::make($password),
        ]);
    }

    /**
     * Pindah ke lingkungan produksi. Di luar lingkungan testing, CSRF kembali aktif,
     * jadi token dikirim eksplisit. Yang diuji di sini guard kata sandi, bukan CSRF.
     */
    private function actAsProduction(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->withSession(['_token' => 'test-token']);
    }

    public function test_weak_admin_password_is_refused_in_production(): void
    {
        $this->setAdminCredentials('password');
        $this->actAsProduction();

        $this->post(route('admin.login.store'), [
            '_token' => 'test-token',
            'email' => 'admin@test.local',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_strong_admin_password_still_works_in_production(): void
    {
        $this->setAdminCredentials('RahasiaPanjang123!');
        $this->actAsProduction();

        $this->post(route('admin.login.store'), [
            '_token' => 'test-token',
            'email' => 'admin@test.local',
            'password' => 'RahasiaPanjang123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_weak_admin_password_is_still_allowed_in_local(): void
    {
        $this->setAdminCredentials('admin123');

        $this->post(route('admin.login.store'), [
            'email' => 'admin@test.local',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }
}
