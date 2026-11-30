@extends('layouts.admin')

@section('title', 'Kelola Produk | Agrinova')
@section('heading', 'Kelola produk')

@section('content')
<div class="admin-toolbar">
    <form method="GET" action="{{ route('admin.products.index') }}" class="admin-filter-form">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau SKU...">
        <select name="status" aria-label="Filter status produk">
            <option value="">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <button type="submit" class="admin-button admin-button--secondary">Terapkan</button>
    </form>
    <a href="{{ route('admin.products.create') }}" class="admin-button admin-button--with-icon">
        <svg class="admin-button-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        <span>Tambah produk</span>
    </a>
</div>

<div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px;">
    <a href="{{ route('admin.products.index') }}"
       class="admin-button {{ !request('type') && !request('category') ? '' : 'admin-button--secondary' }}"
       style="padding: 6px 14px; font-size: 13px; border-radius: 9999px;">
        Semua Produk
    </a>
    <a href="{{ route('admin.products.index', ['type' => 'ready']) }}"
       class="admin-button {{ request('type') === 'ready' ? '' : 'admin-button--secondary' }}"
       style="padding: 6px 14px; font-size: 13px; border-radius: 9999px;">
        Siap Panen
    </a>
    <a href="{{ route('admin.products.index', ['type' => 'preorder']) }}"
       class="admin-button {{ request('type') === 'preorder' ? '' : 'admin-button--secondary' }}"
       style="padding: 6px 14px; font-size: 13px; border-radius: 9999px;">
        Pre-Order
    </a>
    <a href="{{ route('admin.products.index', ['type' => 'hydroponic']) }}"
       class="admin-button {{ request('type') === 'hydroponic' ? '' : 'admin-button--secondary' }}"
       style="padding: 6px 14px; font-size: 13px; border-radius: 9999px;">
        Hidroponik
    </a>

    @foreach ($categories as $cat)
        <a href="{{ route('admin.products.index', ['category' => $cat->slug]) }}"
           class="admin-button {{ request('category') === $cat->slug ? '' : 'admin-button--secondary' }}"
           style="padding: 6px 14px; font-size: 13px; border-radius: 9999px;">
            {{ $cat->name }}
        </a>
    @endforeach
</div>

<section class="admin-panel admin-table-panel">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($products as $product)
                <tr>
                    <td><strong>{{ $product->name }}</strong><small>{{ $product->sku ?: 'SKU belum diisi' }}</small></td>
                    <td>{{ $product->category->name ?? '—' }}</td>
                    <td>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</td>
                    <td><span class="{{ $product->stock <= $product->min_order_quantity ? 'admin-stock-warning' : '' }}">{{ $product->stock }}</span></td>
                    <td><x-admin.status-badge
                        type="product"
                        :record="$product->id"
                        :status="$product->is_active ? 'active' : 'inactive'"
                        :label="$product->is_active ? 'Aktif' : 'Nonaktif'"
                        :options="app(\App\Services\AdminStatusTransitionService::class)->options('product', $product)"
                    /></td>
                    <td class="admin-table-actions">
                        <a href="{{ route('admin.products.edit', $product) }}" class="admin-text-link">Edit</a>
                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk {{ $product->name }} secara permanen? Riwayat order tetap tersimpan, tetapi data produk akan hilang.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="admin-danger-link">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="admin-empty">Belum ada produk yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</section>
@endsection
