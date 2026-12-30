
@extends('layouts.app')

@section('title', 'Edit Bahan Baku')

@section('content')
<h1>Edit Bahan Baku</h1>

<div class="card">
    <form method="POST" action="{{ route('bahan_baku.update', $item) }}">
        @csrf
        @method('PUT')

        <label>Nama Bahan</label>
        <input
            type="text"
            name="nama_bahan"
            value="{{ old('nama_bahan', $item->nama_bahan) }}"
            required
        >

        <label>Jenis Bahan</label>
        <select name="jenis_bahan" id="jenis_bahan" required>
            <option value="ayam_hidup" {{ old('jenis_bahan', $item->jenis_bahan) == 'ayam_hidup' ? 'selected' : '' }}>
                Ayam Hidup
            </option>
            <option value="pendukung" {{ old('jenis_bahan', $item->jenis_bahan) == 'pendukung' ? 'selected' : '' }}>
                Bahan Pendukung
            </option>
        </select>

        <div id="stokAyamField">
            <label>Stok Ayam Hidup (Ekor)</label>
            <input
                type="number"
                name="stok_ekor"
                value="{{ old('stok_ekor', $item->stok_ekor) }}"
                min="0"
                step="1"
            >
            @error('stok_ekor') <small style="color:red">{{ $message }}</small> @enderror

            <label>Total Berat Stok Ayam (Kg)</label>
            <input
                type="number"
                name="stok_kg"
                value="{{ old('stok_kg', $item->stok_kg) }}"
                min="0"
                step="0.01"
            >
            @error('stok_kg') <small style="color:red">{{ $message }}</small> @enderror
            <small class="muted">Koreksi stok di sini tidak mengubah riwayat penerimaan atau produksi.</small>
        </div>

        <div id="stokPendukungField">
            <label>Jumlah Stok Bahan Pendukung</label>
            <input
                type="number"
                name="stok_jumlah"
                value="{{ old('stok_jumlah', $item->stok_jumlah) }}"
                min="0"
                step="0.01"
            >
            @error('stok_jumlah') <small style="color:red">{{ $message }}</small> @enderror
        </div>

        <div id="batasMinimumField" style="display:none">
            <label>Batas Minimum Ayam Hidup (Ekor)</label>
            <input
                type="number"
                name="batas_minimum_ekor"
                value="{{ old('batas_minimum_ekor', $item->batas_minimum_ekor ?? 0) }}"
                min="0"
                step="1"
            >
        </div>

        <div id="beratPerEkorField" style="display:none">
            <label>Rata-rata Berat Ayam per Ekor (Kg)</label>
            <input
                type="number"
                name="berat_per_ekor_kg"
                value="{{ old('berat_per_ekor_kg', $item->berat_per_ekor_kg) }}"
                min="0.001"
                step="0.001"
            >
            <small class="muted">Dipakai untuk menghitung berat penerimaan dan pemakaian produksi secara otomatis.</small>
            @error('berat_per_ekor_kg') <small style="color:red">{{ $message }}</small> @enderror
        </div>

        <label>Satuan</label>
        <select name="satuan" id="satuan" required>
            <option value="">Pilih satuan</option>
        </select>

        <label>Keterangan</label>
        <textarea name="keterangan">{{ old('keterangan', $item->keterangan) }}</textarea>

        <div class="actions" style="margin-top:18px">
            <button type="submit">Simpan</button>
            <a class="btn btn-secondary" href="{{ route('bahan_baku.index') }}">Kembali</a>
        </div>
    </form>
</div>

<script>
    const jenisBahan = document.getElementById('jenis_bahan');
    const satuan = document.getElementById('satuan');
    const batasMinimumField = document.getElementById('batasMinimumField');
    const beratPerEkorField = document.getElementById('beratPerEkorField');
    const stokAyamField = document.getElementById('stokAyamField');
    const stokPendukungField = document.getElementById('stokPendukungField');
    const batasMinimumInput = document.querySelector('[name="batas_minimum_ekor"]');
    const beratPerEkorInput = document.querySelector('[name="berat_per_ekor_kg"]');
    const stokEkorInput = document.querySelector('[name="stok_ekor"]');
    const stokKgInput = document.querySelector('[name="stok_kg"]');
    const stokJumlahInput = document.querySelector('[name="stok_jumlah"]');

    const oldSatuan = @json(old('satuan', $item->satuan));

    function toggleForm() {
        const ayamHidup = jenisBahan.value === 'ayam_hidup';

        batasMinimumField.style.display = ayamHidup ? 'block' : 'none';
        beratPerEkorField.style.display = ayamHidup ? 'block' : 'none';
        stokAyamField.style.display = ayamHidup ? 'block' : 'none';
        stokPendukungField.style.display = ayamHidup ? 'none' : 'block';
        batasMinimumInput.required = ayamHidup;
        beratPerEkorInput.required = ayamHidup;
        stokEkorInput.required = ayamHidup;
        stokKgInput.required = ayamHidup;
        stokJumlahInput.required = !ayamHidup;

        const pilihan = ayamHidup
            ? [
                { value: 'ekor', text: 'Ekor' },
                { value: 'kg', text: 'Kg' }
            ]
            : [
                { value: 'pcs', text: 'Pcs' },
                { value: 'pack', text: 'Pack' },
                { value: 'roll', text: 'Roll' }
            ];

        satuan.innerHTML = '<option value="">Pilih satuan</option>';

        pilihan.forEach(item => {
            const option = document.createElement('option');
            option.value = item.value;
            option.textContent = item.text;

            if (oldSatuan === item.value) {
                option.selected = true;
            }

            satuan.appendChild(option);
        });
    }

    jenisBahan.addEventListener('change', toggleForm);
    toggleForm();
</script>
@endsection
