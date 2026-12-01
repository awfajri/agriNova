<?php

namespace App\Http\Controllers;

use App\Models\EduwisataReservation;
use App\Models\SiteSetting;
use App\Models\TrainingRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationTrackingController extends Controller
{
    public function index(): View
    {
        return view('registrations.track');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'max:24'],
            'whatsapp' => ['required', 'string', 'max:30'],
        ]);

        $reference = strtoupper(trim($validated['reference_number']));
        $phone = $this->normalizePhone($validated['whatsapp']);
        $type = str_starts_with($reference, 'TRN-')
            ? 'pelatihan'
            : (str_starts_with($reference, 'EDU-') ? 'eduwisata' : null);

        // Nomor yang tidak menyisakan digit berarti tidak boleh dipakai sebagai
        // faktor kedua. normalizePhone() memetakan "abc" dan "xyz" ke string kosong
        // yang sama, jadi tanpa penjagaan ini dua nomor sembarang akan saling cocok.
        if (strlen($phone) < 9) {
            return back()
                ->withInput()
                ->withErrors(['whatsapp' => 'Nomor WhatsApp tidak valid.']);
        }

        $record = match ($type) {
            'pelatihan' => TrainingRegistration::query()
                ->where('reference_number', $reference)
                ->get()
                ->first(function (TrainingRegistration $item) use ($phone) {
                    $stored = $this->normalizePhone($item->whatsapp);

                    return $stored !== '' && $stored === $phone;
                }),
            'eduwisata' => EduwisataReservation::query()
                ->where('reference_number', $reference)
                ->get()
                ->first(function (EduwisataReservation $item) use ($phone) {
                    $stored = $this->normalizePhone($item->whatsapp);

                    return $stored !== '' && $stored === $phone;
                }),
            default => null,
        };

        if (! $record) {
            return back()
                ->withInput()
                ->withErrors(['reference_number' => 'Data tidak ditemukan. Pastikan kode referensi dan nomor WhatsApp sudah benar.']);
        }

        // Tandai record ini sudah lolos verifikasi dua faktor di sesi ini.
        // Halaman detail hanya mau menyajikan record yang ada di sini.
        $request->session()->put('verified_registration', [
            'type' => $type,
            'id' => (int) $record->getKey(),
        ]);

        return redirect()->route('registrations.show', [$type, $record->reference_number]);
    }

    public function show(Request $request, string $type, string $reference): View|RedirectResponse
    {
        abort_unless(in_array($type, ['pelatihan', 'eduwisata'], true), 404);

        // Verifikasi sesi diperiksa lebih dulu, sebelum database disentuh. Kalau lookup
        // dijalankan duluan, beda antara 302 (referensi ada) dan 404 (referensi tidak ada)
        // bisa dipakai menebak referensi mana yang valid tanpa nomor WhatsApp.
        $verified = $request->session()->get('verified_registration');

        if (! is_array($verified) || ($verified['type'] ?? null) !== $type) {
            return redirect()
                ->route('registrations.track')
                ->withErrors(['reference_number' => 'Silakan verifikasi kode referensi dan nomor WhatsApp terlebih dahulu.']);
        }

        $registration = $type === 'pelatihan'
            ? TrainingRegistration::query()
                ->with('trainingClass')
                ->where('reference_number', strtoupper($reference))
                ->first()
            : EduwisataReservation::query()
                ->where('reference_number', strtoupper($reference))
                ->first();

        // Referensi tidak ada dan referensi milik orang lain diperlakukan sama:
        // satu jenis respons, supaya tidak ada sinyal yang bisa dibaca penyerang.
        if (! $registration || (int) ($verified['id'] ?? 0) !== (int) $registration->getKey()) {
            return redirect()
                ->route('registrations.track')
                ->withErrors(['reference_number' => 'Silakan verifikasi kode referensi dan nomor WhatsApp terlebih dahulu.']);
        }

        $whatsappUrl = $this->buildWhatsAppUrl($type, $registration);

        return view('registrations.show', compact('registration', 'type', 'whatsappUrl'));
    }

    private function buildWhatsAppUrl(string $type, EduwisataReservation|TrainingRegistration $registration): string
    {
        $settingWa = SiteSetting::get('whatsapp');
        $rawPhone = filled($settingWa)
            ? $settingWa
            : config('agrinova.whatsapp_number', '6285156287360');

        $cleanPhone = $this->normalizePhone((string) $rawPhone) ?: '6285156287360';

        if ($type === 'eduwisata') {
            $visitDate = $registration->visit_date?->translatedFormat('d M Y') ?? '-';
            $message = "Halo Admin Agrinova, saya ingin konfirmasi *Reservasi Eduwisata*:\n\n"
                . "Kode Referensi: *#{$registration->reference_number}*\n"
                . "Nama PIC: {$registration->contact_name}\n"
                . (filled($registration->group_name) && $registration->group_name !== '-' ? "Rombongan: {$registration->group_name}\n" : '')
                . "Paket: {$registration->package_name}\n"
                . "Tanggal Kunjungan: {$visitDate}\n"
                . "Sesi: {$registration->session}\n"
                . "Jumlah Peserta: {$registration->participants} orang\n\n"
                . "Mohon konfirmasi ketersediaan jadwal dan instruksi pembayaran DP-nya. Terima kasih!";
        } else {
            $classTitle = $registration->trainingClass->title ?? $registration->class_title ?? 'Pelatihan Budidaya';
            $trainingDate = $registration->preferred_date?->translatedFormat('d M Y') ?? '-';
            $message = "Halo Admin Agrinova, saya ingin konfirmasi *Pendaftaran Pelatihan*:\n\n"
                . "Kode Referensi: *#{$registration->reference_number}*\n"
                . "Nama Peserta: {$registration->name}\n"
                . "Program: {$classTitle}\n"
                . "Tanggal Pelatihan: {$trainingDate}\n"
                . "Jumlah Peserta: {$registration->participants} orang\n\n"
                . "Mohon informasi jadwal dan langkah selanjutnya. Terima kasih!";
        }

        return 'https://wa.me/' . $cleanPhone . '?text=' . rawurlencode($message);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?: '';

        if (str_starts_with($digits, '08')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8') && strlen($digits) >= 10) {
            return '62' . $digits;
        }

        return $digits;
    }
}