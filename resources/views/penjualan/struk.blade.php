<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $penjualan->kode_penjualan }}</title>
    <style>
        body { margin:0; padding:24px; color:#1f2937; font:14px Arial,sans-serif; }
        .receipt { max-width:760px; margin:0 auto; }
        .receipt-header { display:flex; justify-content:space-between; gap:20px; border-bottom:2px solid #28664f; padding-bottom:16px; }
        h1 { margin:0 0 5px; color:#28664f; }
        p { margin:4px 0; }
        .meta { margin:18px 0; display:grid; grid-template-columns:1fr 1fr; gap:8px 20px; }
        table { width:100%; border-collapse:collapse; }
        th,td { padding:10px 7px; text-align:left; border-bottom:1px solid #d9e2dc; vertical-align:top; }
        th { background:#edf4ef; }
        .number { text-align:right; white-space:nowrap; }
        .total { margin:18px 0 0 auto; width:min(100%,320px); }
        .total-row { display:flex; justify-content:space-between; padding:5px 0; }
        .grand-total { border-top:2px solid #28664f; margin-top:7px; padding-top:10px; font-size:18px; font-weight:bold; }
        .paid { color:#28664f; font-weight:bold; }
        .actions { max-width:760px; margin:18px auto; }
        button { padding:10px 16px; border:0; border-radius:6px; color:white; background:#28664f; cursor:pointer; }
        @media print {
            body { padding:0; }
            .actions { display:none; }
        }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="receipt-header">
            <div>
                <h1>PoultryStock</h1>
                <p>Struk transaksi penjualan</p>
            </div>
            <div style="text-align:right">
                <strong>{{ $penjualan->kode_penjualan }}</strong>
                <p>{{ $penjualan->tanggal->format('d/m/Y') }}</p>
            </div>
        </header>

        <section class="meta">
            <div><strong>Pelanggan:</strong> {{ $penjualan->pelanggan->nama_perusahaan ?? 'Umum' }}</div>
            <div><strong>Kasir:</strong> {{ $penjualan->user->nama ?? $penjualan->user->name ?? '-' }}</div>
            <div><strong>Pembayaran:</strong> {{ ucfirst($penjualan->metode_pembayaran) }}</div>
            <div class="paid"><strong>Status:</strong> {{ ucfirst($penjualan->status_pembayaran) }}</div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Jumlah / Berat</th>
                    <th class="number">Harga/Kg</th>
                    <th class="number">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($penjualan->detailPenjualan as $detail)
                    <tr>
                        <td>{{ $detail->produk->nama_produk ?? '-' }}</td>
                        <td>
                            @if($detail->jumlah_ekor > 0)
                                @foreach($detail->berat_per_ekor ?? [] as $index => $weight)
                                    <div>
                                        Ekor {{ $index + 1 }}: {{ number_format($weight, 2, ',', '.') }} kg
                                        × Rp {{ number_format($detail->harga_per_kg, 0, ',', '.') }}
                                        = Rp {{ number_format($weight * $detail->harga_per_kg, 0, ',', '.') }}
                                    </div>
                                @endforeach
                                <strong>{{ $detail->jumlah_ekor }} ekor · total {{ number_format($detail->jumlah_kg, 2, ',', '.') }} kg</strong>
                            @else
                                {{ number_format($detail->jumlah_kg, 2, ',', '.') }} kg
                            @endif
                        </td>
                        <td class="number">Rp {{ number_format($detail->harga_per_kg, 0, ',', '.') }}</td>
                        <td class="number">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <section class="total">
            <div class="total-row"><span>Total pembayaran</span><strong>Rp {{ number_format($penjualan->total_harga, 0, ',', '.') }}</strong></div>
            <div class="total-row grand-total"><span>Dibayar</span><span>Rp {{ number_format($penjualan->total_harga, 0, ',', '.') }}</span></div>
        </section>

        @if($penjualan->keterangan)
            <p style="margin-top:20px"><strong>Keterangan:</strong> {{ $penjualan->keterangan }}</p>
        @endif
        <p style="margin-top:30px;text-align:center">Terima kasih atas pembelian Anda.</p>
    </main>
    <div class="actions"><button type="button" onclick="window.print()">Cetak Struk</button></div>
</body>
</html>
