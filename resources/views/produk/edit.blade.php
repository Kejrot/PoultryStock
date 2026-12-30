
@extends('layouts.app')
@section('title','Edit Produk')

@section('content')
<h1>Edit Produk</h1>

<div class="card">
    <form method="POST" action="{{ route('produk.update',$item) }}">
        @csrf
        @method('PUT')

        <label>Nama Produk</label>
        <input name="nama_produk"
            value="{{ old('nama_produk', $item->nama_produk) }}" required>

        <label>Kategori</label>
        <input name="kategori"
            value="{{ old('kategori', $item->kategori) }}">

        <label>Satuan</label>
        <select name="satuan" required>
            <option value="kg" {{ old('satuan', $item->satuan) === 'kg' ? 'selected' : '' }}>Kg</option>
            <option value="ekor" {{ old('satuan', $item->satuan) === 'ekor' ? 'selected' : '' }}>Ekor (ayam utuh)</option>
        </select>

        <label>Harga Jual Default (Rp/Kg)</label>
        <input type="number" name="harga_jual"
            value="{{ old('harga_jual', $item->harga_jual) }}"
            min="0" step="0.01" required>

        <label>Batas Minimum Stok (Kg)</label>
        <input type="number" name="batas_minimum_kg"
            value="{{ old('batas_minimum_kg', $item->batas_minimum_kg) }}"
            min="0" step="0.01" required>

        <label>Atur Stok Berat (Kg)</label>
        <input type="number" name="stok_kg"
            value="{{ old('stok_kg', $stok->jumlah_kg ?? 0) }}"
            min="0" step="0.01" required>

        <div id="stokEkorField" style="display:{{ old('satuan', $item->satuan) === 'ekor' ? 'block' : 'none' }}">
            <label>Atur Stok Ayam Utuh (Ekor)</label>
            <input type="number" name="stok_ekor"
                value="{{ old('stok_ekor', $stok->jumlah_ekor ?? 0) }}"
                min="0" step="1">
        </div>

        <small class="muted">Perubahan stok di sini akan mengganti saldo stok saat ini.</small>

        <label>Keterangan</label>
        <textarea name="keterangan">{{ old('keterangan', $item->keterangan) }}</textarea>

        <div class="actions" style="margin-top:18px">
            <button type="submit">Simpan</button>
            <a class="btn btn-secondary" href="{{ route('produk.index') }}">Kembali</a>
        </div>
    </form>
</div>
<script>
    const satuanProduk = document.querySelector('[name="satuan"]');
    const stokEkorField = document.getElementById('stokEkorField');
    const stokEkorInput = document.querySelector('[name="stok_ekor"]');

    function aturStokEkor() {
        const perEkor = satuanProduk.value === 'ekor';
        stokEkorField.style.display = perEkor ? 'block' : 'none';
        stokEkorInput.required = perEkor;
    }

    satuanProduk.addEventListener('change', aturStokEkor);
    aturStokEkor();
</script>
@endsection
