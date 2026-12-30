
@extends('layouts.app')

@section('title', 'Tambah Bahan Baku')

@section('content')
<h1>Tambah Bahan Baku</h1>

<div class="card">
    <form method="POST" action="{{ route('bahan_baku.store') }}">
        @csrf

        <label>Nama Bahan</label>
        <input
            type="text"
            name="nama_bahan"
            value="{{ old('nama_bahan') }}"
            placeholder="Contoh: Ayam Hidup, Plastik, Kardus"
            required
        >

        <label>Jenis Bahan</label>
        <select name="jenis_bahan" id="jenis_bahan" required>
            <option value="">Pilih jenis bahan</option>
            <option value="ayam_hidup" {{ old('jenis_bahan') == 'ayam_hidup' ? 'selected' : '' }}>
                Ayam Hidup
            </option>
            <option value="pendukung" {{ old('jenis_bahan') == 'pendukung' ? 'selected' : '' }}>
                Bahan Pendukung
            </option>
        </select>

        <div id="batasMinimumField" style="display:none">
            <label>Batas Minimum Ayam Hidup (Ekor)</label>
            <input
                type="number"
                name="batas_minimum_ekor"
                value="{{ old('batas_minimum_ekor', 0) }}"
                min="0"
                step="1"
            >
        </div>

        <div id="beratPerEkorField" style="display:none">
            <label>Rata-rata Berat Ayam per Ekor (Kg)</label>
            <input
                type="number"
                name="berat_per_ekor_kg"
                value="{{ old('berat_per_ekor_kg') }}"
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
        <textarea name="keterangan">{{ old('keterangan') }}</textarea>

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
    const batasMinimumInput = document.querySelector('[name="batas_minimum_ekor"]');
    const beratPerEkorInput = document.querySelector('[name="berat_per_ekor_kg"]');

    const oldSatuan = @json(old('satuan'));

    function toggleForm() {
        const ayamHidup = jenisBahan.value === 'ayam_hidup';

        batasMinimumField.style.display = ayamHidup ? 'block' : 'none';
        beratPerEkorField.style.display = ayamHidup ? 'block' : 'none';
        batasMinimumInput.required = ayamHidup;
        beratPerEkorInput.required = ayamHidup;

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
