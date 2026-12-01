<?php

namespace Tests\Feature;

use App\Models\EduwisataReservation;
use App\Models\TrainingClass;
use App\Models\TrainingRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracking_accepts_training_number_in_08_format(): void
    {
        $registration = TrainingRegistration::query()->create([
            'reference_number' => 'TRN-261127-TEST01',
            'class_title' => 'Pelatihan Hidroponik',
            'name' => 'Nadia',
            'whatsapp' => '628123456789',
            'email' => 'nadia@example.com',
            'participants' => 2,
            'preferred_date' => '2026-12-10',
        ]);

        $this->post(route('registrations.lookup'), [
            'reference_number' => strtolower($registration->reference_number),
            'whatsapp' => '08123456789',
        ])->assertRedirect(route('registrations.show', [
            'pelatihan',
            $registration->reference_number,
        ]));
    }

    public function test_tracking_accepts_eduwisata_number_in_62_format(): void
    {
        $reservation = EduwisataReservation::query()->create([
            'reference_number' => 'EDU-261127-TEST02',
            'contact_name' => 'Rina',
            'group_name' => 'SDN Satu',
            'package_name' => 'Paket A (Basic)',
            'whatsapp' => '628123456789',
            'visit_date' => '2026-12-10',
            'session' => 'Sesi Pagi – 08.00 WIB',
            'participants' => 20,
        ]);

        $this->post(route('registrations.lookup'), [
            'reference_number' => $reservation->reference_number,
            'whatsapp' => '62 812-3456-789',
        ])->assertRedirect(route('registrations.show', [
            'eduwisata',
            $reservation->reference_number,
        ]));
    }

    public function test_tracking_rejects_wrong_phone_number(): void
    {
        EduwisataReservation::query()->create([
            'reference_number' => 'EDU-261127-TEST03',
            'contact_name' => 'Rina',
            'group_name' => 'SDN Satu',
            'package_name' => 'Paket A (Basic)',
            'whatsapp' => '628123456789',
            'visit_date' => '2026-12-10',
            'session' => 'Sesi Pagi – 08.00 WIB',
            'participants' => 20,
        ]);

        $this->from(route('registrations.track'))
            ->post(route('registrations.lookup'), [
                'reference_number' => 'EDU-261127-TEST03',
                'whatsapp' => '08199999999',
            ])
            ->assertRedirect(route('registrations.track'))
            ->assertSessionHasErrors('reference_number');
    }

    public function test_training_confirmation_displays_selected_date(): void
    {
        $class = TrainingClass::query()->create([
            'slug' => 'pelatihan-hidroponik',
            'category' => 'Hidroponik',
            'title' => 'Pelatihan Hidroponik',
            'price' => 100000,
            'duration' => '1 hari',
            'schedule' => 'Fleksibel',
            'capacity' => 20,
            'status' => 'Tersedia',
            'is_available' => true,
        ]);

        $registration = TrainingRegistration::query()->create([
            'training_class_id' => $class->id,
            'reference_number' => 'TRN-261127-TEST04',
            'class_title' => $class->title,
            'name' => 'Nadia',
            'whatsapp' => '628123456789',
            'email' => 'nadia@example.com',
            'participants' => 2,
            'preferred_date' => '2026-12-10',
        ]);

        // Halaman konfirmasi hanya terbuka setelah verifikasi dua faktor lewat form lacak.
        $this->post(route('registrations.lookup'), [
            'reference_number' => $registration->reference_number,
            'whatsapp' => $registration->whatsapp,
        ])->assertRedirect(route('registrations.show', ['pelatihan', $registration->reference_number]));

        $this->get(route('registrations.show', ['pelatihan', $registration->reference_number]))
            ->assertOk()
            ->assertSee('Tanggal pelatihan')
            ->assertSee('10 Des 2026');
    }

    public function test_confirmation_page_cannot_be_opened_with_reference_alone(): void
    {
        $class = TrainingClass::query()->create([
            'slug' => 'pelatihan-hidroponik',
            'category' => 'Hidroponik',
            'title' => 'Pelatihan Hidroponik',
            'price' => 100000,
            'duration' => '1 hari',
            'schedule' => 'Fleksibel',
            'capacity' => 20,
            'status' => 'Tersedia',
            'is_available' => true,
        ]);

        $registration = TrainingRegistration::query()->create([
            'training_class_id' => $class->id,
            'reference_number' => 'TRN-261127-TEST05',
            'class_title' => $class->title,
            'name' => 'Nadia',
            'whatsapp' => '628123456789',
            'email' => 'nadia@example.com',
            'participants' => 2,
            'preferred_date' => '2026-12-10',
        ]);

        // Tanpa POST /lacak-pendaftaran lebih dulu, referensi saja tidak boleh membuka data.
        $this->get(route('registrations.show', ['pelatihan', $registration->reference_number]))
            ->assertRedirect(route('registrations.track'))
            ->assertSessionHasErrors('reference_number')
            ->assertDontSee('628123456789');

        // Verifikasi dengan nomor yang salah juga tidak boleh membuka halaman konfirmasi.
        $this->post(route('registrations.lookup'), [
            'reference_number' => $registration->reference_number,
            'whatsapp' => '628000000000',
        ])->assertSessionHasErrors('reference_number');

        $this->get(route('registrations.show', ['pelatihan', $registration->reference_number]))
            ->assertRedirect(route('registrations.track'));
    }

    public function test_reference_existence_is_not_observable_without_verification(): void
    {
        $class = TrainingClass::query()->create([
            'slug' => 'pelatihan-hidroponik',
            'category' => 'Hidroponik',
            'title' => 'Pelatihan Hidroponik',
            'price' => 100000,
            'duration' => '1 hari',
            'schedule' => 'Fleksibel',
            'capacity' => 20,
            'status' => 'Tersedia',
            'is_available' => true,
        ]);

        $registration = TrainingRegistration::query()->create([
            'training_class_id' => $class->id,
            'reference_number' => 'TRN-261127-TEST06',
            'class_title' => $class->title,
            'name' => 'Nadia',
            'whatsapp' => '628123456789',
            'email' => 'nadia@example.com',
            'participants' => 2,
            'preferred_date' => '2026-12-10',
        ]);

        // Referensi yang ADA dan yang TIDAK ADA harus menghasilkan respons yang sama,
        // supaya tidak bisa dipakai menebak referensi mana yang valid.
        $ada = $this->get(route('registrations.show', ['pelatihan', $registration->reference_number]));
        $tidakAda = $this->get(route('registrations.show', ['pelatihan', 'TRN-000000-ZZZZZZ']));

        $ada->assertRedirect(route('registrations.track'));
        $tidakAda->assertRedirect(route('registrations.track'));
        $this->assertSame($ada->getStatusCode(), $tidakAda->getStatusCode());
    }

    public function test_non_numeric_phone_cannot_verify_a_record_with_non_numeric_phone(): void
    {
        // Nomor tersimpan rusak: tidak menyisakan satu digit pun. Tanpa penjagaan,
        // "abc" dan "xyz" sama-sama dinormalisasi jadi string kosong lalu dianggap cocok,
        // sehingga faktor kedua bisa dilewati dengan mengetik huruf sembarang.
        $registration = TrainingRegistration::query()->create([
            'reference_number' => 'TRN-261127-TEST07',
            'class_title' => 'Pelatihan Hidroponik',
            'name' => 'Nadia',
            'whatsapp' => 'abc',
            'email' => 'nadia@example.com',
            'participants' => 2,
            'preferred_date' => '2026-12-10',
        ]);

        $this->from(route('registrations.track'))
            ->post(route('registrations.lookup'), [
                'reference_number' => $registration->reference_number,
                'whatsapp' => 'xyz',
            ])
            ->assertRedirect(route('registrations.track'))
            ->assertSessionHasErrors('whatsapp');

        $this->get(route('registrations.show', ['pelatihan', $registration->reference_number]))
            ->assertRedirect(route('registrations.track'));
    }

    public function test_registration_form_rejects_phone_without_digits(): void
    {
        $class = TrainingClass::query()->create([
            'slug' => 'pelatihan-hidroponik',
            'category' => 'Hidroponik',
            'title' => 'Pelatihan Hidroponik',
            'price' => 100000,
            'duration' => '1 hari',
            'schedule' => 'Fleksibel',
            'capacity' => 20,
            'status' => 'Tersedia',
            'is_available' => true,
        ]);

        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)
            ->from(route('pelatihan.create', $class->slug))
            ->post(route('pelatihan.register', $class->slug), [
                'nama' => 'Nadia',
                'whatsapp' => 'abc',
                'email' => 'nadia@example.com',
                'instansi' => 'SMAN 1',
                'jumlah_peserta' => 2,
                'tanggal_pelatihan' => now()->addDays(7)->toDateString(),
            ])
            ->assertSessionHasErrors('whatsapp');

        $this->assertSame(0, TrainingRegistration::query()->count());
    }

    public function test_confirmation_page_opens_right_after_registering(): void
    {
        $class = TrainingClass::query()->create([
            'slug' => 'pelatihan-hidroponik',
            'category' => 'Hidroponik',
            'title' => 'Pelatihan Hidroponik',
            'price' => 100000,
            'duration' => '1 hari',
            'schedule' => 'Fleksibel',
            'capacity' => 20,
            'status' => 'Tersedia',
            'is_available' => true,
        ]);

        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->post(route('pelatihan.register', $class->slug), [
            'nama' => 'Nadia',
            'whatsapp' => '08123456789',
            'email' => 'nadia@example.com',
            'instansi' => 'SMAN 1',
            'jumlah_peserta' => 2,
            'tanggal_pelatihan' => now()->addDays(7)->toDateString(),
        ]);

        $registration = TrainingRegistration::query()->latest('id')->firstOrFail();

        // Pendaftar yang baru membuat record ini harus langsung melihat halaman konfirmasi,
        // bukan dilempar ke form lacak.
        $response->assertRedirect(route('registrations.show', ['pelatihan', $registration->reference_number]));

        $this->get(route('registrations.show', ['pelatihan', $registration->reference_number]))
            ->assertOk()
            ->assertSee('Tanggal pelatihan');
    }

    public function test_public_pages_include_revision_navigation_and_session_options(): void
    {
        $this->get(route('eduwisata.create', 'paket-a-basic'))
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('Pelatihan budidaya')
            ->assertSee('Pre-order panen')
            ->assertSee('Eduwisata')
            ->assertSee('Tentang Agrinova')
            ->assertSee('Bantuan & kontak')
            ->assertSee('Masuk dengan Google')
            ->assertSee('href="' . route('auth.login') . '"', false)
            ->assertSee('href="' . route('catalog', ['availability' => 'preorder']) . '"', false)
            ->assertSee('href="' . route('about') . '"', false);
    }

    public function test_desktop_navigation_includes_signed_in_mobile_menu_destinations(): void
    {
        $user = \App\Models\User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Aktivitas saya')
            ->assertSee('Pesanan saya')
            ->assertSee('Reservasi saya')
            ->assertSee('Tentang Agrinova')
            ->assertSee('Bantuan & kontak')
            ->assertSee('Akun saya')
            ->assertSee('Keluar')
            ->assertSee('href="' . route('profile.show') . '"', false)
            ->assertSee('href="' . route('registrations.track') . '"', false)
            ->assertSee('action="' . route('auth.logout') . '"', false);
    }

    public function test_eduwisata_reservation_form_contains_four_session_options(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user)->get(route('eduwisata.create', 'paket-a-basic'));

        $response->assertOk()
            ->assertSee('07.30 WIB')
            ->assertSee('08.00 WIB')
            ->assertSee('08.30 WIB')
            ->assertSee('15.30 WIB');
    }

    public function test_admin_layout_uses_sidebar_without_floating_dashboard_button(): void
    {
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.eduwisata.index'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Manajemen Konten')
            ->assertSee('Preferensi')
            ->assertDontSee('class="admin-fab"', false);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('class="admin-fab"', false);
    }
}
