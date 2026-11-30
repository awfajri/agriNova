@extends('layouts.admin')

@section('title', 'Order ' . $order->order_number . ' | Agrinova')
@section('heading', 'Detail order')

@section('content')
<div class="admin-detail-head">
    <div>
        <span class="eyebrow">{{ $order->order_number }}</span>
        <h2>{{ $order->customer_name }}</h2>
        <p>{{ $order->customer_whatsapp }} · dibuat {{ $order->created_at->format('d M Y, H:i') }}</p>
    </div>
    <a href="{{ route('admin.orders.index') }}" class="admin-button admin-button--secondary">Kembali</a>
</div>

<div class="admin-grid-two">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <span class="eyebrow">Isi order</span>
                <h2>Produk</h2>
            </div>
        </div>

        @foreach ($order->items as $item)
            <div class="admin-list-row">
                <span>
                    <strong>{{ $item->product_name }} × {{ $item->quantity }}</strong>
                    <small>Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }} per unit</small>
                </span>
                <strong>Rp {{ number_format((float) $item->total_price, 0, ',', '.') }}</strong>
            </div>
        @endforeach

        <div class="admin-total-row">
            <span>Total</span>
            <strong>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong>
        </div>
    </section>

    <section class="admin-form-panel">
        <div class="admin-panel-head">
            <div>
                <span class="eyebrow">Operasional</span>
                <h2>Perbarui status</h2>
            </div>
        </div>

        <div class="order-detail-statuses">
            <div><span>Status order</span><x-admin.status-badge
                type="order"
                :record="$order->id"
                :status="$order->status"
                :label="$order->statusLabel()"
                :options="app(\App\Services\AdminStatusTransitionService::class)->options('order', $order)"
            /></div>
            <div><span>Status pembayaran</span><x-admin.status-badge
                type="payment"
                :record="$order->id"
                :status="$order->payment_status"
                :label="\App\Services\AdminStatusTransitionService::label('payment', $order->payment_status)"
                :options="app(\App\Services\AdminStatusTransitionService::class)->options('payment', $order)"
                :confirmed-total="$order->total"
                :confirmation="'Verifikasi pembayaran order ' . $order->order_number . ': pastikan dana sebesar Rp ' . number_format((float) $order->total, 0, ',', '.') . ' sudah diterima dan nominalnya sesuai total pesanan.' . ($order->payment_reference ? ' Referensi pembayaran: ' . $order->payment_reference . '.' : '') . ($order->notes ? ' Catatan order: ' . $order->notes : '')"
            /></div>
        </div>

        <form method="POST" action="{{ route('admin.orders.update', $order) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ old('status', $order->status) }}">

            <div class="admin-form-field">
                <label for="order-notes">Catatan</label>
                <textarea id="order-notes" name="notes" rows="5" maxlength="1000">{{ old('notes', $order->notes) }}</textarea>
            </div>

            <button type="submit" class="admin-button">Simpan perubahan</button>
        </form>
    </section>
</div>
@endsection