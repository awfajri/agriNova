<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()?->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login', [
            'configured' => filled(config('admin.email')) && filled(config('admin.password_hash')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (
            ! filled(config('admin.email'))
            || ! filled(config('admin.password_hash'))
            || ! hash_equals(strtolower((string) config('admin.email')), strtolower($validated['email']))
            || ! Hash::check($validated['password'], (string) config('admin.password_hash'))
        ) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password admin tidak sesuai.']);
        }

        // Di produksi, kata sandi default/lemah tidak boleh bisa dipakai login. Tanpa ini,
        // kredensial tes ikut terbawa ke instance yang sudah dipakai orang sungguhan.
        if (app()->environment('production') && $this->isWeakPassword($validated['password'])) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Kata sandi admin masih default/lemah. Ganti ADMIN_PASSWORD_HASH sebelum panel admin dipakai di produksi.']);
        }

        $admin = User::query()->firstOrCreate(
            ['email' => strtolower($validated['email'])],
            [
                'name' => 'Admin Agrinova',
                'password' => Str::random(64),
                'email_verified_at' => now(),
            ],
        );
        $admin->forceFill(['is_admin' => true])->save();

        Auth::login($admin, remember: false);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /**
     * Kata sandi yang lazim dipakai saat testing dan tidak boleh sampai hidup di produksi.
     */
    private function isWeakPassword(string $password): bool
    {
        $weak = [
            'password', 'password1', 'password123', 'passw0rd',
            'admin', 'admin123', 'admin1234', 'administrator',
            '123456', '1234567', '12345678', '123456789',
            'qwerty', 'letmein', 'welcome', 'agrinova',
        ];

        return in_array(mb_strtolower($password), $weak, true);
    }
}