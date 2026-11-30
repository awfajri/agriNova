@extends('layouts.admin')

@section('title', 'Kelola Pelatihan | Agrinova')
@section('heading', 'Kelola pelatihan')

@section('content')
<div class="admin-toolbar">
    <form method="GET" action="{{ route('admin.trainings.index') }}" class="admin-filter-form training-search-form" role="search">
        <label class="visually-hidden" for="training-search">Cari nama kelas</label>
        <input id="training-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama kelas...">
    </form>
    <a href="{{ route('admin.trainings.create') }}" class="admin-button admin-button--with-icon">
        <svg class="admin-button-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        <span>Tambah kelas</span>
    </a>
</div>
<section class="admin-panel admin-table-panel">
    <div class="admin-table-wrap training-desktop-table">
        <table class="admin-table">
            <thead><tr><th>Nama kelas</th><th>Jadwal</th><th>Harga</th><th>Pendaftar</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($classes as $class)
                <tr>
                    <td><strong>{{ $class->title }}</strong><small>{{ $class->category }}</small></td>
                    <td><strong>{{ $class->schedule }}</strong><small>{{ $class->capacity }} kursi tersisa</small></td>
                    <td>Rp {{ number_format((float) $class->price, 0, ',', '.') }}</td>
                    <td>{{ $class->registrations_count }}</td>
                    <td class="admin-table-actions">
                        <a href="{{ route('admin.trainings.edit', $class) }}" class="admin-text-link">Edit</a>
                        @if ($class->registrations_count > 0)
                            <span class="admin-delete-protected" title="Kelas tidak dapat dihapus karena memiliki data pendaftar">Dilindungi</span>
                        @else
                            <button type="button" class="admin-danger-link training-delete-trigger" data-class-name="{{ $class->title }}" data-form="training-delete-{{ $class->id }}">Hapus</button>
                            <form id="training-delete-{{ $class->id }}" method="POST" action="{{ route('admin.trainings.destroy', $class) }}" hidden>
                                @csrf @method('DELETE')
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="admin-empty">Belum ada kelas pelatihan{{ request('q') ? ' yang sesuai pencarian.' : '.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="training-mobile-list">
        @forelse ($classes as $class)
            <article class="training-mobile-card">
                <div class="training-mobile-card-head">
                    <div>
                        <h2>{{ $class->title }}</h2>
                        <p>{{ $class->category }}</p>
                    </div>
                    <span>{{ $class->registrations_count }} pendaftar</span>
                </div>
                <dl class="training-mobile-meta">
                    <div><dt>Jadwal</dt><dd>{{ $class->schedule }}</dd></div>
                    <div><dt>Harga</dt><dd>Rp {{ number_format((float) $class->price, 0, ',', '.') }}</dd></div>
                </dl>
                <p class="training-mobile-seats">{{ $class->capacity }} kursi tersisa</p>
                <div class="training-mobile-actions">
                    <a href="{{ route('admin.trainings.edit', $class) }}" class="admin-button admin-button--secondary">Edit</a>
                    @if ($class->registrations_count > 0)
                        <span class="admin-delete-protected">Data pendaftar dilindungi</span>
                    @else
                        <button type="button" class="admin-button training-delete-trigger" data-class-name="{{ $class->title }}" data-form="training-mobile-delete-{{ $class->id }}">Hapus</button>
                        <form id="training-mobile-delete-{{ $class->id }}" method="POST" action="{{ route('admin.trainings.destroy', $class) }}" hidden>
                            @csrf @method('DELETE')
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="admin-empty">Belum ada kelas pelatihan{{ request('q') ? ' yang sesuai pencarian.' : '.' }}</div>
        @endforelse
    </div>
    {{ $classes->links() }}
</section>

<dialog id="training-delete-dialog" class="training-delete-dialog" aria-labelledby="training-delete-title">
    <form method="dialog">
        <span class="eyebrow">Konfirmasi penghapusan</span>
        <h2 id="training-delete-title">Hapus kelas?</h2>
        <p id="training-delete-message">Kelas ini akan dihapus secara permanen.</p>
        <div class="training-delete-dialog-actions">
            <button type="button" class="admin-button admin-button--secondary" id="training-delete-cancel">Batal</button>
            <button type="button" class="admin-button training-delete-confirm">Hapus kelas</button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dialog = document.getElementById('training-delete-dialog');
    const message = document.getElementById('training-delete-message');
    const cancel = document.getElementById('training-delete-cancel');
    const confirm = dialog?.querySelector('.training-delete-confirm');
    let formId = null;

    document.querySelectorAll('.training-delete-trigger').forEach((button) => {
        button.addEventListener('click', () => {
            formId = button.dataset.form;
            message.textContent = `Hapus kelas "${button.dataset.className}" secara permanen?`;
            dialog.showModal();
        });
    });
    cancel?.addEventListener('click', () => dialog.close());
    confirm?.addEventListener('click', () => {
        if (formId) document.getElementById(formId)?.requestSubmit();
    });
});
</script>
@endpush
@endsection
