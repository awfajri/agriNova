@extends('layouts.admin')

@section('title', 'Pendaftar Pelatihan | Agrinova')
@section('heading', 'Pendaftar pelatihan')

@section('content')
<div class="admin-toolbar">
    <p class="admin-toolbar-note">Tinjau pendaftar dan konfirmasi kelas melalui WhatsApp.</p>
    <form method="GET" class="admin-filter-form">
        <select name="status" aria-label="Filter status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
            <option value="confirmed" @selected(request('status') === 'confirmed')>Dikonfirmasi</option>
            <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
            <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
        </select>
    </form>
</div>
<section class="admin-panel admin-table-panel">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Pendaftar</th><th>Kelas</th><th>Kontak</th><th>Peserta</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($registrations as $registration)
                <tr>
                    <td><strong>{{ $registration->name }}</strong><small>{{ $registration->institution ?: 'Umum' }}</small></td>
                    <td>{{ $registration->class_title }}</td>
                    <td>{{ $registration->whatsapp }}<small>{{ $registration->email }}</small></td>
                    <td>{{ $registration->participants }}</td>
                    <td><x-admin.status-badge
                        type="training_registration"
                        :record="$registration->id"
                        :status="$registration->status"
                        :label="$registration->statusLabel()"
                        :options="app(\App\Services\AdminStatusTransitionService::class)->options('training_registration', $registration)"
                    /></td>
                    <td><span class="admin-table-hint">Klik status untuk mengubah</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="admin-empty">Belum ada pendaftar pelatihan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $registrations->links() }}
</section>
@endsection
