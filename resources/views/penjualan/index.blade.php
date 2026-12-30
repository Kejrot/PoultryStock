@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')

<div class="actions" style="justify-content:space-between">
    <h1>Transaksi</h1>

    <div class="actions">
        <a href="{{ route('penjualan.ayam-utuh.create') }}" class="btn btn-secondary">
            + Transaksi Ayam Utuh
        </a>
        <a href="{{ route('penjualan.create') }}" class="btn">
            + Transaksi Produk
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

<div class="card">
    <h2>Riwayat Transaksi</h2>
    <p class="muted">
        Daftar penjualan, pembayaran, dan struk.
    </p>

    <form method="GET" action="{{ route('penjualan.index') }}"
          style="display:flex; gap:10px; flex-wrap:wrap; align-items:end; margin-bottom:18px">
        <div>
            <label>Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}">
        </div>
        <div>
            <label>Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" value="{{ request('tanggal_akhir') }}">
        </div>
        <button type="submit">Filter</button>
        <a href="{{ route('penjualan.index') }}" class="btn btn-secondary">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode Penjualan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Produk dan Berat</th>
                    <th>Total Harga</th>
                    <th>Pembayaran</th>
                    <th>Dicatat Oleh</th>
                    <th>Struk</th>
                </tr>
            </thead>

            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>{{ $item->kode_penjualan }}</td>

                        <td>
                            {{ $item->pelanggan->nama_perusahaan ?? 'Umum' }}
                        </td>

                        <td>
                            {{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}
                        </td>

                        <td>
                            @foreach($item->detailPenjualan as $detail)
                                <div>
                                    {{ $detail->produk->nama_produk ?? '-' }}:
                                    @if($detail->jumlah_ekor > 0)
                                        {{ number_format($detail->jumlah_ekor) }} ekor /
                                        {{ number_format($detail->jumlah_kg, 2, ',', '.') }} kg
                                    @else
                                        {{ number_format($detail->jumlah_kg, 2, ',', '.') }} kg
                                    @endif
                                </div>
                            @endforeach
                        </td>

                        <td>
                            Rp {{ number_format($item->total_harga, 0, ',', '.') }}
                        </td>

                        <td>{{ ucfirst($item->metode_pembayaran ?? 'tunai') }} · {{ ucfirst($item->status_pembayaran ?? 'lunas') }}</td>

                        <td>
                            {{ $item->user->nama ?? '-' }}
                        </td>

                        <td><a href="{{ route('penjualan.struk', $item) }}" target="_blank">Cetak</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center">
                            Belum ada transaksi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:15px">
        {{ $items->links() }}
    </div>
</div>

@endsection