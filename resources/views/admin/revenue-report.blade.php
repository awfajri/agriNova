<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 32px 38px; }
        body { color: #17382f; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .brand { color: #164b36; font-size: 20px; font-weight: bold; }
        .muted { color: #62736c; }
        .summary { width: 100%; margin: 18px 0; border-collapse: collapse; }
        .summary td { width: 50%; padding: 12px; border: 1px solid #dfe8e3; }
        .summary strong { display: block; margin-top: 5px; font-size: 17px; }
        h1 { margin: 8px 0 4px; font-size: 22px; }
        h2 { margin: 18px 0 8px; font-size: 14px; }
        .chart { margin: 8px 0; }
        table.transactions { width: 100%; border-collapse: collapse; }
        .transactions th, .transactions td { padding: 7px 6px; border-bottom: 1px solid #e4ebe7; text-align: left; }
        .transactions th { background: #f0f6f2; color: #315746; }
        .right { text-align: right !important; }
        .note { margin-top: 10px; font-size: 9px; color: #62736c; }
    </style>
</head>
<body>
    <div class="brand">
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" style="vertical-align: middle; margin-right: 5px;">
            <path d="M20 3C11 3 5 6 5 13c0 3 2 5 5 5 7 0 10-6 10-15Z" fill="#1b6b4a"/>
            <path d="M3 21c3-5 7-8 13-11" fill="none" stroke="#1b6b4a" stroke-width="1.7" stroke-linecap="round"/>
        </svg>
        Agrinova
    </div>
    <h1>Laporan Pemasukan</h1>
    <div class="muted">{{ ucfirst($report['periodLabel']) }} · {{ $report['rangeStart']->format('d M Y') }} – {{ $report['rangeEnd']->format('d M Y') }}</div>

    <table class="summary">
        <tr>
            <td>Total pemasukan<strong>Rp {{ number_format((float) $report['total'], 0, ',', '.') }}</strong></td>
            <td>Transaksi terbayar<strong>{{ number_format($report['transactionCount'], 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <h2>Grafik pemasukan</h2>
    <div class="chart">{!! $report['chartSvg'] !!}</div>

    <h2>Rincian transaksi terbayar</h2>
    <table class="transactions">
        <thead>
            <tr><th>Tanggal</th><th>No. order</th><th>Pelanggan</th><th>Metode</th><th class="right">Total</th></tr>
        </thead>
        <tbody>
            @forelse ($report['orders'] as $order)
                <tr>
                    <td>{{ $order->paid_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ $order->customer_name }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</td>
                    <td class="right">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Tidak ada transaksi terbayar pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="note">Pemasukan mencakup order produk yang pembayarannya terkonfirmasi (paid) dan memiliki waktu pembayaran. Pre-order dicatat melalui order yang sama. Reservasi pelatihan dan eduwisata tidak termasuk karena belum memiliki transaksi pembayaran pada sistem.</p>
    <p class="note">Laporan dibuat pada {{ $report['generatedAt']->format('d M Y, H:i:s') }} WIB.</p>
</body>
</html>
