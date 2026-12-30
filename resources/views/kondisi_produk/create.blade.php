
@extends('layouts.app')

@section('title', 'Laporan Barang Rusak')

@section('content')

<h1>Catat Barang Rusak</h1>
<p class="muted">Laporan ini akan mengurangi stok produk yang rusak.</p>

<div class="card">
    <form method="POST" action="{{ route('kondisi-produk.store') }}">
        @csrf

        <label>Hasil Produksi</label>
        <select name="hasil_produksi_id" required>
            <option value="">Pilih hasil produksi</option>
            @foreach($hasil as $h)
                <option value="{{ $h->id }}">
                    ID {{ $h->id }} — Produk ID {{ $h->produk_id }} — {{ $h->berat_hasil_kg }} kg
                </option>
            @endforeach
        </select>

        <label>Berat Produk Rusak (kg)</label>
        <input
            type="number"
            name="berat_produk_kg"
            min="0.01"
            step="0.01"
            value="{{ old('berat_produk_kg') }}"
            required
        >

        <input type="hidden" name="kondisi" value="rusak">

        <label>Alasan Kerusakan</label>
        <textarea name="alasan">{{ old('alasan') }}</textarea>

        <label>Tanggal Dicatat</label>
        <input
            type="date"
            name="tanggal_catat"
            value="{{ date('Y-m-d') }}"
            required
        >

        <button style="margin-top:16px">Simpan</button>

        <a class="btn btn-secondary" href="{{ route('kondisi-produk.index') }}">
            Kembali
        </a>
    </form>
</div>

@endsection