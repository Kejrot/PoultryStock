
@extends('layouts.app')

@section('title', 'Catat Produksi')

@section('content')

<style>
    .production-form-container {
        max-width: 1000px;
    }

    .form-heading {
        margin-bottom: 24px;
    }

    .form-heading h1 {
        color: #263B31;
        font-size: 26px;
        font-weight: 700;
        margin: 0 0 7px;
    }

    .form-heading p {
        color: #66776D;
        font-size: 14px;
        margin: 0;
    }

    .form-card {
        background: #fff;
        border: 1px solid #E5ECE7;
        border-radius: 14px;
        padding: 28px;
        box-shadow: 0 3px 12px rgba(38,59,49,.04);
    }

    .form-section {
        margin-bottom: 25px;
    }

    .form-section h3 {
        color: #28664F;
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid #E5ECE7;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 18px 22px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-group label {
        color: #34483C;
        font-size: 13px;
        font-weight: 600;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 11px 13px;
        border: 1px solid #DCE5DE;
        border-radius: 8px;
        background: #fff;
        color: #263B31;
        font-size: 13px;
        outline: none;
        font-family: inherit;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #39765F;
        box-shadow: 0 0 0 3px rgba(57,118,95,.10);
    }

    .form-group textarea {
        min-height: 90px;
        resize: vertical;
    }

    .product-row,
    .support-row {
        display: grid;
        gap: 13px;
        background: #F8FAF8;
        border: 1px solid #E5ECE7;
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 12px;
    }

    .product-row {
        grid-template-columns: 1.4fr 1fr 1fr auto;
        align-items: end;
    }

    .support-row {
        grid-template-columns: 1.4fr 1fr auto;
        align-items: start;
    }

    .support-row .form-group {
        width: 100%;
        min-width: 0;
    }

    .support-row .form-group label {
        display: block;
        min-height: 16px;
        margin-bottom: 0;
    }

    .support-row .form-group select,
    .support-row .form-group input {
        height: 42px;
    }

    .support-row .unit-info {
        display: block;
        min-height: 14px;
        margin-top: 0;
        font-size: 11px;
        color: #66776D;
    }

    .support-row .btn-remove {
        align-self: start;
        margin-top: 24px;
    }

    .btn-add {
        background: #EAF3ED;
        color: #28664F;
        border: 1px solid #D5E5D9;
        border-radius: 8px;
        padding: 10px 15px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .btn-add:hover {
        background: #DCECE0;
    }

    .btn-remove {
        background: #FFF0EF;
        color: #B94E48;
        border: 1px solid #F1D5D2;
        border-radius: 8px;
        padding: 11px 13px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
    }

    .btn-remove:hover {
        background: #FCE1DE;
    }

    .total-box {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #EAF3ED;
        border: 1px solid #D8E8DC;
        border-radius: 10px;
        padding: 16px 18px;
        margin-top: 16px;
    }

    .total-box span {
        color: #28664F;
        font-size: 13px;
        font-weight: 600;
    }

    .total-box strong {
        color: #28664F;
        font-size: 21px;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 28px;
        padding-top: 20px;
        border-top: 1px solid #E5ECE7;
    }

    .btn-save,
    .btn-back {
        border-radius: 8px;
        padding: 11px 20px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        border: none;
    }

    .btn-save {
        background: #28664F;
        color: white;
    }

    .btn-save:hover {
        background: #1F513E;
    }

    .btn-back {
        background: #EEF3EF;
        color: #34483C;
    }

    .error-message {
        color: #C0392B;
        font-size: 12px;
    }

    .unit-info {
        font-size: 11px;
        color: #66776D;
        margin-top: 5px;
    }

    @media(max-width:650px) {
        .form-card {
            padding: 20px;
        }

        .form-grid,
        .product-row,
        .support-row {
            grid-template-columns: 1fr;
        }

        .support-row .btn-remove {
            margin-top: 0;
            justify-self: start;
        }

        .form-actions {
            flex-direction: column;
        }

        .form-actions a,
        .form-actions button {
            text-align: center;
        }
    }
</style>

<div class="production-form-container">

    <div class="form-heading">
        <h1>Catat Produksi</h1>
        <p>Masukkan data produksi.</p>
    </div>

    <div class="form-card">

        <form method="POST" action="{{ route('produksi-data.store') }}">
            @csrf

            {{-- INFORMASI PRODUKSI --}}
            <div class="form-section">

                <h3>Informasi Produksi</h3>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Tanggal Produksi</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="{{ old('tanggal', date('Y-m-d')) }}"
                            required
                        >

                        @error('tanggal')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label>Target Produksi (kg)</label>

                        <input
                            type="number"
                            name="target_produksi_kg"
                            min="0"
                            step="0.01"
                            value="{{ old('target_produksi_kg', 0) }}"
                        >

                        @error('target_produksi_kg')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                </div>
            </div>

            {{-- PENGGUNAAN BAHAN BAKU --}}
            <div class="form-section">

                <h3>Penggunaan Bahan Baku</h3>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Bahan Baku</label>

                        <select name="bahan_baku_id" id="bahan_baku_id" required>
                            <option value="">Pilih bahan baku</option>

                            @foreach($bahan as $b)
                                <option
                                    value="{{ $b->id }}"
                                    data-berat-per-ekor="{{ $b->berat_per_ekor_kg ?? 0 }}"
                                    {{ old('bahan_baku_id') == $b->id ? 'selected' : '' }}
                                >
                                    {{ $b->nama_bahan }}
                                </option>
                            @endforeach
                        </select>

                        @error('bahan_baku_id')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label>Jumlah Ayam (ekor)</label>

                        <input
                            type="number"
                            name="jumlah_ekor"
                            min="1"
                            step="1"
                            value="{{ old('jumlah_ekor') }}"
                            placeholder="Contoh: 100"
                            required
                        >

                        @error('jumlah_ekor')
                            <span class="error-message">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label>Berat Ayam Digunakan (kg, otomatis)</label>

                        <input
                            type="number"
                            id="berat_bahan_kg"
                            value="0"
                            readonly
                        >

                        <small class="unit-info">Jumlah ekor × rata-rata berat per ekor dari data bahan baku.</small>
                    </div>

                </div>

            </div>

            {{-- PENGGUNAAN BAHAN PENDUKUNG --}}
            <div class="form-section">

                <h3>Penggunaan Bahan Pendukung</h3>

                <p style="font-size:13px;color:#66776D;margin-top:-8px;margin-bottom:17px;">
                    Opsional, isi jika digunakan.
                </p>

                <div id="support-container">

                    @php
                        $oldSupportIds = old('bahan_pendukung_id', []);
                        $oldSupportAmounts = old('jumlah_satuan', []);
                    @endphp

                    @foreach($oldSupportIds as $index => $oldSupportId)

                        <div class="support-row">

                            <div class="form-group">
                                <label>Bahan Pendukung</label>

                                <select
                                    name="bahan_pendukung_id[]"
                                    onchange="aturSatuan(this)"
                                >
                                    <option value="">Pilih bahan pendukung</option>

                                    @foreach($bahanPendukung as $bp)
                                        <option
                                            value="{{ $bp->id }}"
                                            data-satuan="{{ $bp->satuan }}"
                                            {{ $oldSupportId == $bp->id ? 'selected' : '' }}
                                        >
                                            {{ $bp->nama_bahan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Jumlah Digunakan</label>

                                <input
                                    type="number"
                                    name="jumlah_satuan[]"
                                    min="0.01"
                                    step="0.01"
                                    value="{{ $oldSupportAmounts[$index] ?? '' }}"
                                    placeholder="Contoh: 100"
                                >

                                <small class="unit-info">
                                    Satuan: {{ $bahanPendukung->firstWhere('id', $oldSupportId)?->satuan ?? '-' }}
                                </small>
                            </div>

                            <button
                                type="button"
                                class="btn-remove"
                                onclick="hapusBahan(this)"
                            >
                                Hapus
                            </button>

                        </div>

                    @endforeach

                </div>

                <button
                    type="button"
                    class="btn-add"
                    onclick="tambahBahan()"
                >
                    + Tambah Bahan Pendukung
                </button>

                @error('bahan_pendukung_id')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('bahan_pendukung_id.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('jumlah_satuan')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('jumlah_satuan.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror

            </div>

            {{-- HASIL PRODUKSI --}}
            <div class="form-section">

                <h3>Hasil Produksi</h3>

                <p style="font-size:13px;color:#66776D;margin-top:-8px;margin-bottom:17px;">
                    Masukkan jenis produk dan berat hasilnya.
                </p>

                <div id="product-container">

                    @php
                        $oldProduk = old('produk_id', ['']);
                        $oldBerat = old('berat_hasil_kg', ['']);
                        $oldJumlahEkorHasil = old('jumlah_ekor_hasil', []);
                    @endphp

                    @foreach($oldProduk as $index => $oldId)

                        <div class="product-row">

                            <div class="form-group">
                                <label>Jenis Produk</label>

                                <select name="produk_id[]" required>
                                    <option value="">Pilih produk</option>

                                    @foreach($produk as $p)
                                        <option
                                            value="{{ $p->id }}"
                                            data-satuan="{{ $p->satuan }}"
                                            {{ $oldId == $p->id ? 'selected' : '' }}
                                        >
                                            {{ $p->nama_produk }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Berat Hasil (kg)</label>

                                <input
                                    type="number"
                                    name="berat_hasil_kg[]"
                                    min="0.01"
                                    step="0.01"
                                    value="{{ $oldBerat[$index] ?? '' }}"
                                    placeholder="Contoh: 100"
                                    required
                                    class="berat-produk"
                                >
                            </div>

                            <div class="form-group jumlah-ekor-group" style="display:none">
                                <label>Jumlah Ayam Utuh (ekor)</label>
                                <input
                                    type="number"
                                    name="jumlah_ekor_hasil[]"
                                    min="0"
                                    step="1"
                                    value="{{ $oldJumlahEkorHasil[$index] ?? 0 }}"
                                    class="jumlah-ekor-hasil"
                                >
                            </div>

                            <button
                                type="button"
                                class="btn-remove"
                                onclick="hapusProduk(this)"
                                style="{{ count($oldProduk) === 1 ? 'visibility:hidden;' : '' }}"
                            >
                                Hapus
                            </button>

                        </div>

                    @endforeach

                </div>

                <button
                    type="button"
                    class="btn-add"
                    onclick="tambahProduk()"
                >
                    + Tambah Jenis Produk
                </button>

                <div class="total-box">
                    <span>Total Hasil Produksi</span>
                    <strong id="total-hasil">0,00 kg</strong>
                </div>

                @error('produk_id')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('berat_hasil_kg')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('produk_id.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                @error('berat_hasil_kg.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror

            </div>

            {{-- KETERANGAN --}}
            <div class="form-section">

                <h3>Keterangan</h3>

                <div class="form-group">
                    <textarea
                        name="keterangan"
                        placeholder="Catatan produksi (opsional)..."
                    >{{ old('keterangan') }}</textarea>
                </div>

            </div>

            {{-- TOMBOL --}}
            <div class="form-actions">

                <a
                    class="btn-back"
                    href="{{ route('produksi-data.index') }}"
                >
                    Kembali
                </a>

                <button type="submit" class="btn-save">
                    Simpan Produksi
                </button>

            </div>

        </form>

    </div>

</div>

<script>
    const bahanBakuSelect = document.getElementById('bahan_baku_id');
    const jumlahAyamInput = document.querySelector('[name="jumlah_ekor"]');
    const beratAyamOutput = document.getElementById('berat_bahan_kg');

    function hitungBeratAyam() {
        const option = bahanBakuSelect.options[bahanBakuSelect.selectedIndex];
        const beratPerEkor = option
            ? parseFloat(option.dataset.beratPerEkor) || 0
            : 0;
        const jumlahEkor = parseInt(jumlahAyamInput.value, 10) || 0;

        beratAyamOutput.value = (beratPerEkor * jumlahEkor).toFixed(2);
    }

    bahanBakuSelect.addEventListener('change', hitungBeratAyam);
    jumlahAyamInput.addEventListener('input', hitungBeratAyam);

    // TAMBAH BAHAN PENDUKUNG
    function tambahBahan() {

        const container = document.getElementById('support-container');

        const row = document.createElement('div');

        row.className = 'support-row';

        row.innerHTML = `
            <div class="form-group">
                <label>Bahan Pendukung</label>

                <select
                    name="bahan_pendukung_id[]"
                    onchange="aturSatuan(this)"
                >
                    <option value="">Pilih bahan pendukung</option>

                    @foreach($bahanPendukung as $bp)
                        <option
                            value="{{ $bp->id }}"
                            data-satuan="{{ $bp->satuan }}"
                        >
                            {{ $bp->nama_bahan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Jumlah Digunakan</label>

                <input
                    type="number"
                    name="jumlah_satuan[]"
                    min="0.01"
                    step="0.01"
                    placeholder="Contoh: 100"
                >

                <small class="unit-info">Satuan: -</small>
            </div>

            <button
                type="button"
                class="btn-remove"
                onclick="hapusBahan(this)"
            >
                Hapus
            </button>
        `;

        container.appendChild(row);
    }

    // HAPUS BAHAN PENDUKUNG
    function hapusBahan(button) {
        button.closest('.support-row').remove();
    }

    // TAMPILKAN SATUAN BAHAN
    function aturSatuan(select) {

        const row = select.closest('.support-row');

        const info = row.querySelector('.unit-info');

        const selectedOption = select.options[select.selectedIndex];

        const satuan = selectedOption.dataset.satuan || '-';

        info.textContent = 'Satuan: ' + satuan;
    }

    // TAMBAH JENIS PRODUK
    function tambahProduk() {

        const container = document.getElementById('product-container');

        const row = document.createElement('div');

        row.className = 'product-row';

        row.innerHTML = `
            <div class="form-group">
                <label>Jenis Produk</label>

                <select name="produk_id[]" required>
                    <option value="">Pilih produk</option>

                    @foreach($produk as $p)
                        <option value="{{ $p->id }}" data-satuan="{{ $p->satuan }}">
                            {{ $p->nama_produk }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Berat Hasil (kg)</label>

                <input
                    type="number"
                    name="berat_hasil_kg[]"
                    min="0.01"
                    step="0.01"
                    placeholder="Contoh: 100"
                    required
                    class="berat-produk"
                >
            </div>

            <div class="form-group jumlah-ekor-group" style="display:none">
                <label>Jumlah Ayam Utuh (ekor)</label>
                <input
                    type="number"
                    name="jumlah_ekor_hasil[]"
                    min="0"
                    step="1"
                    value="0"
                    class="jumlah-ekor-hasil"
                >
            </div>

            <button
                type="button"
                class="btn-remove"
                onclick="hapusProduk(this)"
            >
                Hapus
            </button>
        `;

        container.appendChild(row);

        aturJumlahEkorProduk(row.querySelector('select'));
        aturTombolHapus();
        hitungTotal();
    }

    function aturJumlahEkorProduk(select) {
        const row = select.closest('.product-row');
        const jumlahGroup = row.querySelector('.jumlah-ekor-group');
        const jumlahInput = row.querySelector('.jumlah-ekor-hasil');
        const selectedOption = select.options[select.selectedIndex];
        const isPerEkor = selectedOption && selectedOption.dataset.satuan === 'ekor';

        jumlahGroup.style.display = isPerEkor ? 'flex' : 'none';
        jumlahInput.required = isPerEkor;
        jumlahInput.min = isPerEkor ? '1' : '0';

        if (!isPerEkor) {
            jumlahInput.value = '0';
        }
    }

    // HAPUS PRODUK
    function hapusProduk(button) {

        const container = document.getElementById('product-container');

        if (container.children.length <= 1) {
            return;
        }

        button.closest('.product-row').remove();

        aturTombolHapus();
        hitungTotal();
    }

    // ATUR TOMBOL HAPUS PRODUK
    function aturTombolHapus() {

        const rows = document.querySelectorAll('.product-row');

        rows.forEach(row => {

            const button = row.querySelector('.btn-remove');

            button.style.visibility =
                rows.length === 1 ? 'hidden' : 'visible';

        });
    }

    // HITUNG TOTAL HASIL PRODUKSI
    function hitungTotal() {

        const inputs = document.querySelectorAll('.berat-produk');

        let total = 0;

        inputs.forEach(input => {
            total += parseFloat(input.value) || 0;
        });

        document.getElementById('total-hasil').textContent =
            total.toLocaleString('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + ' kg';
    }

    // EVENT INPUT BERAT PRODUK
    document.addEventListener('input', function(event) {

        if (event.target.classList.contains('berat-produk')) {
            hitungTotal();
        }

    });

    document.addEventListener('change', function(event) {
        if (event.target.matches('.product-row select')) {
            aturJumlahEkorProduk(event.target);
        }
    });

    // INISIALISASI
    document.querySelectorAll('.support-row select').forEach(select => {
        aturSatuan(select);
    });

    document.querySelectorAll('.product-row select').forEach(select => {
        aturJumlahEkorProduk(select);
    });

    hitungBeratAyam();
    aturTombolHapus();
    hitungTotal();
</script>

@endsection
