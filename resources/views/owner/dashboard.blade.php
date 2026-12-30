
@extends('layouts.app')

@section('title', 'Dashboard Owner')

@section('content')

<h1>Dashboard Owner</h1>
<p class="muted">Ringkasan penjualan, keuangan, persediaan, dan produksi PoultryStock.</p>

<form method="GET" action="{{ route('dashboard') }}" class="owner-filter">
    <div>
        <label for="bulan">Bulan laporan</label>
        <input type="month" id="bulan" name="bulan" value="{{ $bulanDipilih }}">
    </div>
    <button type="submit">Tampilkan Bulan</button>
    <a class="btn btn-secondary" href="{{ route('dashboard') }}">Bulan Ini</a>
    <p class="muted">Filter berlaku untuk penjualan, pengeluaran, produksi, dan laporan barang rusak. Stok menunjukkan kondisi saat ini.</p>
</form>

<style>
    .owner-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }

    .owner-card {
        background: #fff;
        border: 1px solid #e5e9ee;
        border-radius: 10px;
        padding: 20px;
    }

    .owner-card .muted {
        font-size: 14px;
    }

    .owner-card h2 {
        margin: 12px 0 0;
        font-size: 24px;
    }

    .warning-section {
        margin-top: 24px;
        background: #fff;
        border: 1px solid #e5e9ee;
        border-radius: 10px;
        padding: 20px;
    }

    .warning-section h2 {
        margin-top: 0;
        font-size: 20px;
    }

    .warning-item {
        padding: 13px 15px;
        margin-top: 10px;
        border: 1px solid #f1d6a5;
        background: #fff9ed;
        border-radius: 8px;
    }

    .warning-item strong {
        display: block;
        margin-bottom: 5px;
    }

    .warning-empty {
        padding: 15px;
        background: #f0f8f3;
        border-radius: 8px;
        color: #246b48;
    }

    .owner-filter,
    .owner-panel {
        margin-top: 22px;
        background: #fff;
        border: 1px solid #e5e9ee;
        border-radius: 10px;
        padding: 20px;
    }

    .owner-filter {
        display: flex;
        align-items: end;
        gap: 12px;
        flex-wrap: wrap;
    }

    .owner-filter label {
        display: block;
        margin-bottom: 5px;
    }

    .owner-filter input {
        min-width: 180px;
    }

    .owner-filter .muted {
        margin: 0;
    }

    .owner-panel h2 {
        margin-top: 0;
        font-size: 20px;
    }

    .sales-chart-wrap {
        position: relative;
        width: 100%;
        min-height: 280px;
    }

    .sales-chart-wrap canvas {
        width: 100%;
        height: 280px;
    }

    .best-seller-list {
        display: grid;
        gap: 10px;
    }

    .best-seller-item {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding: 12px;
        border-radius: 8px;
        background: #f6f9f6;
    }

    @media(max-width: 900px) {
        .owner-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media(max-width: 550px) {
        .owner-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="owner-grid">

    <div class="owner-card">
        <div class="muted">Penjualan Periode</div>
        <h2>Rp {{ number_format($totalPenjualanBulanIni ?? 0, 0, ',', '.') }}</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Pengeluaran Operasional</div>
        <h2>Rp {{ number_format($totalPengeluaranBulanIni ?? 0, 0, ',', '.') }}</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Selisih Penjualan dan Pengeluaran</div>
        <h2>Rp {{ number_format(($totalPenjualanBulanIni ?? 0) - ($totalPengeluaranBulanIni ?? 0), 0, ',', '.') }}</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Stok Bahan Baku</div>
        <h2>{{ number_format($totalBahanBaku ?? 0, 2, ',', '.') }} kg</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Ayam Hidup</div>
        <h2>{{ number_format($totalEkor ?? 0) }} ekor</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Stok Produk Jadi</div>
        <h2>{{ number_format($totalProdukJadi ?? 0, 2, ',', '.') }} kg</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Produksi Bulan Dipilih</div>
        <h2>{{ number_format($totalProduksiPeriode ?? 0) }} kali</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Hasil Produksi Bulan Dipilih</div>
        <h2>{{ number_format($hasilProduksiPeriode ?? 0, 2, ',', '.') }} kg</h2>
    </div>

    <div class="owner-card">
        <div class="muted">Laporan Barang Rusak Bulan Dipilih</div>
        <h2>{{ number_format($totalProdukBermasalahPeriode ?? 0) }}</h2>
    </div>

</div>

<section class="owner-panel">
    <h2>Tren Penjualan</h2>
    <p class="muted">Grafik mengikuti rentang tanggal. Rentang panjang diringkas per bulan.</p>
    <div class="sales-chart-wrap">
        <canvas id="salesTrend" role="img" aria-label="Grafik tren penjualan"></canvas>
    </div>
</section>

<section class="owner-panel">
    <h2>Produk Terlaris</h2>
    <p class="muted">Diurutkan berdasarkan nilai penjualan pada rentang tanggal yang dipilih.</p>
    @if($bestSellingProducts->isEmpty())
        <div class="warning-empty">Belum ada transaksi pada periode ini.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Terjual</th>
                        <th>Nilai Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bestSellingProducts as $item)
                        <tr>
                            <td>{{ $item->produk->nama_produk ?? '-' }}</td>
                            <td>
                                @if($item->produk?->isSoldPerBird())
                                    {{ number_format($item->total_ekor) }} ekor
                                    ({{ number_format($item->total_kg, 2, ',', '.') }} kg)
                                @else
                                    {{ number_format($item->total_kg, 2, ',', '.') }} kg
                                @endif
                            </td>
                            <td>Rp {{ number_format($item->total_penjualan, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{-- PERINGATAN STOK MENIPIS --}}
<div class="warning-section">

    <h2>Peringatan Stok Menipis</h2>
    <p class="muted">Daftar bahan baku dan produk yang stoknya sudah mencapai atau berada di bawah batas minimum.</p>

    @if(($stokAyamMenipis ?? collect())->isEmpty() && ($stokProdukMenipis ?? collect())->isEmpty())

        <div class="warning-empty">
            Semua stok yang dipantau masih berada di atas batas minimum.
        </div>

    @else

        @foreach($stokAyamMenipis ?? [] as $item)
            <div class="warning-item">
                <strong>Ayam Hidup - {{ $item->nama_bahan }}</strong>
                Stok saat ini: {{ number_format($item->stok_ekor) }} ekor
                <br>
                Batas minimum: {{ number_format($item->batas_minimum_ekor) }} ekor
            </div>
        @endforeach

        @foreach($stokProdukMenipis ?? [] as $item)
            <div class="warning-item">
                <strong>Produk: {{ $item->nama_produk }}</strong>
                Stok saat ini: {{ number_format($item->stok_normal_kg ?? 0, 2, ',', '.') }} kg
                <br>
                Batas minimum: {{ number_format($item->batas_minimum_kg, 2, ',', '.') }} kg
            </div>
        @endforeach

    @endif

</div>

<script>
    (() => {
        const canvas = document.getElementById('salesTrend');
        const labels = @json($salesChart['labels']);
        const values = @json($salesChart['values']);

        if (!canvas || !canvas.getContext) return;

        const context = canvas.getContext('2d');
        const formatter = new Intl.NumberFormat('id-ID');

        function drawChart() {
            const scale = window.devicePixelRatio || 1;
            const width = canvas.clientWidth;
            const height = canvas.clientHeight;

            if (!width || !height) return;

            canvas.width = width * scale;
            canvas.height = height * scale;
            context.setTransform(scale, 0, 0, scale, 0, 0);
            context.clearRect(0, 0, width, height);

            const padding = { top: 16, right: 18, bottom: 36, left: 70 };
            const chartWidth = width - padding.left - padding.right;
            const chartHeight = height - padding.top - padding.bottom;
            const maximum = Math.max(...values, 1);
            const steps = 4;

            context.font = '12px Inter, Arial, sans-serif';
            context.textAlign = 'right';
            context.textBaseline = 'middle';
            context.strokeStyle = '#e5ece7';
            context.fillStyle = '#66776d';

            for (let step = 0; step <= steps; step++) {
                const y = padding.top + chartHeight * step / steps;
                const amount = maximum * (steps - step) / steps;
                context.beginPath();
                context.moveTo(padding.left, y);
                context.lineTo(width - padding.right, y);
                context.stroke();
                context.fillText('Rp ' + formatter.format(amount), padding.left - 8, y);
            }

            const points = values.map((value, index) => ({
                x: padding.left + (values.length <= 1 ? chartWidth / 2 : chartWidth * index / (values.length - 1)),
                y: padding.top + chartHeight - (value / maximum) * chartHeight
            }));

            if (points.length) {
                context.beginPath();
                points.forEach((point, index) => {
                    if (index === 0) context.moveTo(point.x, point.y);
                    else context.lineTo(point.x, point.y);
                });
                context.strokeStyle = '#28664f';
                context.lineWidth = 3;
                context.stroke();

                context.fillStyle = '#28664f';
                points.forEach(point => {
                    context.beginPath();
                    context.arc(point.x, point.y, 3, 0, Math.PI * 2);
                    context.fill();
                });
            }

            const labelStep = Math.max(1, Math.ceil(labels.length / 8));
            context.fillStyle = '#66776d';
            context.textAlign = 'center';
            labels.forEach((label, index) => {
                if (index % labelStep === 0 || index === labels.length - 1) {
                    const x = padding.left + (labels.length <= 1 ? chartWidth / 2 : chartWidth * index / (labels.length - 1));
                    context.fillText(label, x, height - 14);
                }
            });
        }

        drawChart();
        window.addEventListener('resize', drawChart);
    })();
</script>

@endsection
