@extends('layouts.admin')

@section('title', 'Kelola Order | Agrinova')
@section('heading', 'Kelola order')

@section('content')
<div class="admin-toolbar">
    <form method="GET" action="{{ route('admin.orders.index') }}" class="admin-filter-form">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor order atau nama...">
        <select name="status" aria-label="Filter status order">
            <option value="">Semua status</option>
            @foreach (\App\Models\Order::statusOptions() as $status => $label)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="admin-button admin-button--secondary">Terapkan</button>
    </form>
</div>

<section class="admin-panel admin-table-panel">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Order</th><th>Pelanggan</th><th>Total</th><th>Pembayaran</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><strong>{{ $order->order_number }}</strong><small>{{ $order->created_at->format('d M Y, H:i') }}</small></td>
                    <td><strong>{{ $order->customer_name }}</strong><small>{{ $order->customer_whatsapp }}</small></td>
                    <td>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                    <td><x-admin.status-badge
                        type="payment"
                        :record="$order->id"
                        :status="$order->payment_status"
                        :label="\App\Services\AdminStatusTransitionService::label('payment', $order->payment_status)"
                        :options="app(\App\Services\AdminStatusTransitionService::class)->options('payment', $order)"
                        :confirmed-total="$order->total"
                        :confirmation="'Verifikasi pembayaran order ' . $order->order_number . ': pastikan dana sebesar Rp ' . number_format((float) $order->total, 0, ',', '.') . ' sudah diterima dan nominalnya sesuai total pesanan.' . ($order->payment_reference ? ' Referensi pembayaran: ' . $order->payment_reference . '.' : '') . ($order->notes ? ' Catatan order: ' . $order->notes : '')"
                    /></td>
                    <td><x-admin.status-badge
                        type="order"
                        :record="$order->id"
                        :status="$order->status"
                        :label="$order->statusLabel()"
                        :options="app(\App\Services\AdminStatusTransitionService::class)->options('order', $order)"
                    /></td>
                    <td><a href="{{ route('admin.orders.show', $order) }}" class="admin-text-link">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="admin-empty">Belum ada order.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
</section>
@endsection
