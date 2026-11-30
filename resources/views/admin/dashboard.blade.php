@extends('layouts.admin')

@section('title', 'Dashboard Admin | Agrinova')
@section('heading', 'Dashboard')

@section('content')
<div class="admin-metric-grid">
    <a href="{{ route('admin.orders.index') }}" class="admin-metric">
        <span>Total order</span><strong>{{ number_format($metrics['orders']) }}</strong>
        <small>{{ number_format($metrics['pendingOrders']) }} menunggu pembayaran atau diproses</small>
    </a>
    <a href="#revenue" class="admin-metric">
        <span>Pendapatan terbayar</span><strong>Rp {{ number_format((float) $metrics['revenue'], 0, ',', '.') }}</strong>
        <small>Akumulasi order dengan pembayaran terkonfirmasi</small>
    </a>
    <a href="#inventory" class="admin-metric">
        <span>Stok perlu dicek</span><strong>{{ number_format($metrics['lowStock']) }}</strong>
        <small>Produk aktif pada atau di bawah stok minimum</small>
    </a>
    <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="admin-metric">
        <span>Review menunggu</span><strong>{{ number_format($metrics['reviews']) }}</strong>
        <small>{{ $metrics['reviews'] ? 'Perlu moderasi' : 'Tidak ada review menunggu' }}</small>
    </a>
    <a href="{{ route('admin.training-registrations.index', ['status' => 'pending']) }}" class="admin-metric">
        <span>Pendaftar pelatihan</span><strong>{{ number_format($metrics['trainingRegistrations']) }}</strong>
        <small>{{ $metrics['trainingRegistrations'] ? 'Menunggu ditinjau' : 'Semua pendaftaran sudah ditinjau' }}</small>
    </a>
    <a href="{{ route('admin.eduwisata.index', ['status' => 'pending']) }}" class="admin-metric">
        <span>Reservasi eduwisata</span><strong>{{ number_format($metrics['eduwisataReservations']) }}</strong>
        <small>{{ $metrics['eduwisataReservations'] ? 'Menunggu konfirmasi' : 'Tidak ada reservasi menunggu' }}</small>
    </a>
</div>

<div class="admin-dashboard-grid">
    <section class="admin-panel admin-revenue-panel" id="revenue" data-revenue-widget
        data-data-url="{{ route('admin.revenue.data') }}"
        data-export-url="{{ route('admin.revenue.export', ['period' => $revenueChart['period']]) }}">
        <div class="admin-panel-head">
            <div><span class="eyebrow">Analitik keuangan</span><h2>Grafik pemasukan</h2></div>
            <a href="{{ route('admin.revenue.export', ['period' => $revenueChart['period']]) }}" class="admin-button admin-button--secondary" data-revenue-export>Export PDF</a>
        </div>
        <div class="revenue-summary">
            <div><span>Total pemasukan</span><strong data-revenue-total>Rp {{ number_format((float) $revenueChart['total'], 0, ',', '.') }}</strong></div>
            <div><span>Transaksi terbayar</span><strong data-revenue-count>{{ number_format($revenueChart['transactionCount']) }}</strong></div>
        </div>
        <div class="revenue-period-controls" role="group" aria-label="Periode pemasukan">
            <button type="button" data-revenue-period="daily" aria-pressed="true">Harian</button>
            <button type="button" data-revenue-period="weekly" aria-pressed="false">Mingguan</button>
            <button type="button" data-revenue-period="monthly" aria-pressed="false">Bulanan</button>
        </div>
        <p class="revenue-period-label" data-revenue-label>{{ ucfirst($revenueChart['periodLabel']) }}</p>
        <div class="revenue-chart" data-revenue-chart role="img" aria-label="Grafik pemasukan harian untuk 30 hari terakhir"></div>
        <p class="revenue-empty" data-revenue-empty @if ($revenueChart['transactionCount'] > 0) hidden @endif>Tidak ada pembayaran terkonfirmasi pada periode ini.</p>
        <p class="revenue-source-note">Pemasukan menghitung order produk yang berstatus paid dan memiliki waktu pembayaran. Pre-order dicatat melalui order terkait; reservasi pelatihan/eduwisata tidak termasuk karena belum memiliki transaksi pembayaran.</p>
    </section>

    <section class="admin-panel admin-action-panel">
        <div class="admin-panel-head">
            <div><span class="eyebrow">Tindak lanjut</span><h2>Perlu perhatian</h2></div>
        </div>
        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="admin-list-row">
            <span><strong>Pesanan</strong><small>Menunggu pembayaran atau proses</small></span><strong>{{ number_format($metrics['pendingOrders']) }}</strong>
        </a>
        <a href="{{ route('admin.training-registrations.index', ['status' => 'pending']) }}" class="admin-list-row">
            <span><strong>Pelatihan</strong><small>Pendaftaran menunggu ditinjau</small></span><strong>{{ number_format($metrics['trainingRegistrations']) }}</strong>
        </a>
        <a href="{{ route('admin.eduwisata.index', ['status' => 'pending']) }}" class="admin-list-row">
            <span><strong>Reservasi</strong><small>Permintaan kunjungan menunggu</small></span><strong>{{ number_format($metrics['eduwisataReservations']) }}</strong>
        </a>
        <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="admin-list-row">
            <span><strong>Review</strong><small>Menunggu moderasi</small></span><strong>{{ number_format($metrics['reviews']) }}</strong>
        </a>
    </section>

    <section class="admin-panel admin-activity-panel">
        <div class="admin-panel-head">
            <div><span class="eyebrow">Aktivitas terbaru</span><h2>Pesanan terbaru</h2></div>
            <a href="{{ route('admin.orders.index') }}" class="admin-text-link">Lihat semua <span aria-hidden="true">→</span></a>
        </div>
        @forelse ($recentOrders as $order)
            <div class="admin-list-row admin-order-dashboard-row">
                <a href="{{ route('admin.orders.show', $order) }}" class="admin-order-dashboard-link">
                    <span><strong>{{ $order->order_number }}</strong><small>{{ $order->customer_name }} · {{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</small></span>
                    <strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong>
                </a>
                <x-admin.status-badge
                    type="order"
                    :record="$order->id"
                    :status="$order->status"
                    :label="$order->statusLabel()"
                    :options="app(\App\Services\AdminStatusTransitionService::class)->options('order', $order)"
                />
            </div>
        @empty
            <p class="admin-empty">Belum ada order.</p>
        @endforelse
    </section>

    <section class="admin-panel admin-inventory-panel" id="inventory">
        <div class="admin-panel-head">
            <div><span class="eyebrow">Persediaan</span><h2>Stok perlu dicek</h2></div>
            <a href="{{ route('admin.products.index') }}" class="admin-text-link">Kelola produk</a>
        </div>
        @forelse ($lowStockProducts as $product)
            <a href="{{ route('admin.products.edit', $product) }}" class="admin-list-row">
                <span><strong>{{ $product->name }}</strong><small>{{ $product->category->name ?? 'Tanpa kategori' }} · minimum {{ $product->min_order_quantity }} unit</small></span>
                <span class="admin-stock-warning">{{ $product->stock }} unit</span>
            </a>
        @empty
            <p class="admin-empty">Semua stok masih aman.</p>
        @endforelse
    </section>
</div>

<script>
window.adminRevenueInitial = @json($revenueChart);
</script>
@endsection
