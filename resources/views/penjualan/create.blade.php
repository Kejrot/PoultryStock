@extends('layouts.app')

@section('title', $wholeChickenOnly ? 'Transaksi Ayam Utuh' : 'Buat Transaksi')

@section('content')

<div class="actions" style="justify-content:space-between; margin-bottom:20px">
    <div>
        <h1>{{ $wholeChickenOnly ? 'Transaksi Ayam Utuh' : 'Buat Transaksi' }}</h1>
        <p class="muted">
            {{ $wholeChickenOnly
                ? 'Masukkan jumlah ekor, lalu pilih atau ketik berat aktual masing-masing ayam. Harga setiap ekor dihitung otomatis dari berat × harga per kg.'
                : 'Catat penjualan, pembayaran, dan pengurangan stok produk.' }}
        </p>
    </div>
    <a href="{{ route('penjualan.index') }}" class="btn btn-secondary">Kembali</a>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Periksa kembali data transaksi.</strong>
        <ul style="margin:8px 0 0 20px">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($wholeChickenOnly)
    <datalist id="beratAyamUtuhOptions">
        @foreach([0.75, 1, 1.25, 1.5, 1.75, 2, 2.5, 3] as $beratPilihan)
            <option value="{{ $beratPilihan }}"></option>
        @endforeach
    </datalist>
@endif

<form method="POST" action="{{ route('penjualan.store') }}">
    @csrf

    <div class="card">
        <h2>Informasi Transaksi</h2>
        <div class="form-grid">
            <div>
                <label>Pelanggan</label>
                <select name="pelanggan_id">
                    <option value="">Pelanggan umum / tanpa pelanggan</option>
                    @foreach($pelanggan as $p)
                        <option value="{{ $p->id }}" {{ old('pelanggan_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->nama_perusahaan }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Tanggal Transaksi</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required>
            </div>
            <div>
                <label>Metode Pembayaran</label>
                <select name="metode_pembayaran" required>
                    <option value="tunai" {{ old('metode_pembayaran', 'tunai') === 'tunai' ? 'selected' : '' }}>Tunai</option>
                    <option value="transfer" {{ old('metode_pembayaran') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                    <option value="qris" {{ old('metode_pembayaran') === 'qris' ? 'selected' : '' }}>QRIS</option>
                </select>
                <small class="muted">Transaksi dicatat lunas saat disimpan.</small>
            </div>
        </div>
        <div style="margin-top:18px">
            <label>Keterangan</label>
            <textarea name="keterangan" rows="3" placeholder="Keterangan tambahan (opsional)">{{ old('keterangan') }}</textarea>
        </div>
    </div>

    <div class="card">
        <h2>{{ $wholeChickenOnly ? 'Ayam Utuh yang Dijual' : 'Produk yang Dijual' }}</h2>
        <p class="muted">
            @if($wholeChickenOnly)
                Harga/kg mengikuti Data Produk. Masukkan jumlah ekor untuk mengisi berat aktual masing-masing ayam; subtotal dihitung otomatis berdasarkan total kg.
            @else
                Harga/kg selalu mengikuti Data Produk. Untuk ayam utuh, masukkan berat aktual masing-masing ekor.
            @endif
        </p>

        <div class="table-wrap">
            <table class="transaction-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Stok</th>
                        <th>Jumlah / Berat</th>
                        <th>Harga/kg di Data Produk</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($produk as $i => $p)
                        @php
                            $stokProduk = $stok->get($p->id);
                            $jumlahKg = old("items.$i.jumlah_kg", '');
                            $jumlahEkor = old("items.$i.jumlah_ekor", '');
                            $beratPerEkor = old("items.$i.berat_per_ekor", []);
                            $perEkor = $p->isSoldPerBird();
                        @endphp
                        <tr class="product-row"
                            data-index="{{ $i }}"
                            data-per-ekor="{{ $perEkor ? '1' : '0' }}"
                            data-stock-kg="{{ $stokProduk->jumlah_kg ?? 0 }}"
                            data-stock-ekor="{{ $stokProduk->jumlah_ekor ?? 0 }}"
                            data-price="{{ $p->harga_jual ?? 0 }}">
                            <td>
                                <strong>{{ $p->nama_produk }}</strong>
                                <input type="hidden" class="produk-id" value="{{ $p->id }}">
                            </td>
                            <td>
                                @if($perEkor)
                                    {{ number_format($stokProduk->jumlah_ekor ?? 0) }} ekor
                                    <small class="muted" style="display:block">
                                        {{ number_format($stokProduk->jumlah_kg ?? 0, 2, ',', '.') }} kg
                                    </small>
                                @else
                                    {{ number_format($stokProduk->jumlah_kg ?? 0, 2, ',', '.') }} kg
                                @endif
                            </td>
                            <td>
                                <div class="kg-field" style="{{ $perEkor ? 'display:none' : '' }}">
                                    <label>Berat (kg)</label>
                                    <input type="number" class="jumlah-kg" min="0.01" step="0.01"
                                           value="{{ $jumlahKg }}" placeholder="0">
                                </div>
                                <div class="ekor-field" style="{{ $perEkor ? '' : 'display:none' }}">
                                    @if($wholeChickenOnly)
                                        <input type="hidden" class="jumlah-ekor" value="{{ max(1, count($beratPerEkor)) }}">
                                        <div class="berat-ekor-list"
                                             data-initial-weights='@json(count($beratPerEkor) ? $beratPerEkor : [""])'></div>
                                        <button type="button" class="btn btn-secondary add-bird">+ Tambah 1 ekor</button>
                                    @else
                                        <label>Jumlah (ekor)</label>
                                        <input type="number" class="jumlah-ekor" min="1" step="1"
                                               value="{{ $jumlahEkor }}" placeholder="0">
                                        <div class="berat-ekor-list"></div>
                                    @endif
                                </div>
                                <small class="stock-error" aria-live="polite"></small>
                            </td>
                            <td>
                                Rp {{ number_format($p->harga_jual ?? 0, 0, ',', '.') }}
                                @if((float) ($p->harga_jual ?? 0) <= 0)
                                    <small style="display:block;color:#b42318">Harga belum diatur; transaksi tidak dapat disimpan.</small>
                                @endif
                            </td>
                            <td><strong class="subtotal">Rp0</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="total-box">
            <div><span class="muted">Total Berat</span><strong id="totalBerat">0 kg</strong></div>
            <div><span class="muted">Total Pembayaran</span><strong id="totalHarga">Rp0</strong></div>
        </div>
    </div>

    <div class="actions" style="justify-content:flex-end">
        <a href="{{ route('penjualan.index') }}" class="btn btn-secondary">Batal</a>
        <button type="submit">Simpan Transaksi & Pembayaran</button>
    </div>
</form>

<style>
    .form-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:18px; }
    .transaction-table { width:100%; min-width:900px; border-collapse:collapse; }
    .transaction-table th,.transaction-table td { padding:12px; border-bottom:1px solid #e5e7eb; text-align:left; vertical-align:top; }
    .transaction-table th { background:#f4f6f8; white-space:nowrap; }
    .transaction-table input { width:140px; }
    .berat-ekor-list { display:grid; gap:8px; margin-top:8px; }
    .berat-ekor-list label { display:grid; gap:4px; font-size:12px; }
    .bird-weight-row { display:flex; align-items:end; gap:8px; }
    .bird-weight-row label { flex:1; }
    .bird-weight-row button { white-space:nowrap; }
    .add-bird { margin-top:10px; }
    .harga-per-ekor { min-height:16px; }
    .stock-error { display:block; color:#b42318; }
    .total-box { display:flex; justify-content:space-between; gap:20px; padding:18px; background:#f4f6f8; border-radius:8px; }
    .total-box div { display:grid; gap:4px; }
    .total-box strong { color:#216653; font-size:20px; }
    @media(max-width:800px) { .form-grid { grid-template-columns:1fr; } }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = document.querySelectorAll('.product-row');
    const wholeChickenOnly = @json($wholeChickenOnly);
    const rupiah = value => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(value);

    function setWeightFields(row, count, active) {
        const list = row.querySelector('.berat-ekor-list');
        const existing = Array.from(list.querySelectorAll('.berat-ekor'))
            .map(input => input.value);
        list.replaceChildren();

        for (let index = 0; index < count; index++) {
            const label = document.createElement('label');
            label.textContent = `Berat ekor ${index + 1} (kg)`;
            const input = document.createElement('input');
            input.type = 'number';
            input.className = 'berat-ekor';
            input.min = '0.01';
            input.step = '0.01';
            input.setAttribute('list', 'beratAyamUtuhOptions');
            input.placeholder = 'Contoh: 1,25';
            input.value = existing[index] || '';
            input.required = active;
            input.disabled = !active;
            if (active) input.name = `items[${row.dataset.index}][berat_per_ekor][${index}]`;
            label.appendChild(input);
            const priceLabel = document.createElement('small');
            priceLabel.className = 'harga-per-ekor muted';
            label.appendChild(priceLabel);
            list.appendChild(label);
        }
    }

    function addBirdWeight(row, value) {
        const list = row.querySelector('.berat-ekor-list');
        const birdNumber = list.querySelectorAll('.berat-ekor').length + 1;
        const entry = document.createElement('div');
        entry.className = 'bird-weight-row';

        const label = document.createElement('label');
        label.textContent = `Berat ekor ${birdNumber} (kg)`;
        const input = document.createElement('input');
        input.type = 'number';
        input.className = 'berat-ekor';
        input.min = '0.01';
        input.step = '0.01';
        input.setAttribute('list', 'beratAyamUtuhOptions');
        input.placeholder = 'Contoh: 1,25';
        input.value = value || '';
        input.required = true;

        const priceLabel = document.createElement('small');
        priceLabel.className = 'harga-per-ekor muted';
        label.append(input, priceLabel);

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'btn btn-secondary remove-bird';
        removeButton.textContent = 'Hapus';
        entry.append(label, removeButton);
        list.appendChild(entry);
    }

    function syncBirdWeights(row) {
        const list = row.querySelector('.berat-ekor-list');
        const inputs = list.querySelectorAll('.berat-ekor');
        const countInput = row.querySelector('.jumlah-ekor');

        countInput.value = String(inputs.length);
        inputs.forEach((input, index) => {
            input.name = `items[${row.dataset.index}][berat_per_ekor][${index}]`;
            input.parentElement.firstChild.textContent = `Berat ekor ${index + 1} (kg)`;
            const removeButton = input.closest('.bird-weight-row').querySelector('.remove-bird');
            removeButton.disabled = inputs.length === 1;
        });

        updateTotals();
    }

    function updateRow(row) {
        const index = row.dataset.index;
        const perEkor = row.dataset.perEkor === '1';
        const price = parseFloat(row.dataset.price) || 0;
        const stockKg = parseFloat(row.dataset.stockKg) || 0;
        const stockEkor = parseInt(row.dataset.stockEkor, 10) || 0;
        const productId = row.querySelector('.produk-id');
        const kgInput = row.querySelector('.jumlah-kg');
        const countInput = row.querySelector('.jumlah-ekor');
        let kg = 0;
        let count = 0;

        if (perEkor) {
            count = parseInt(countInput.value, 10) || 0;
            const active = count > 0;
            if (active) productId.name = `items[${index}][produk_id]`;
            else productId.removeAttribute('name');
            countInput.name = active ? `items[${index}][jumlah_ekor]` : '';
            countInput.required = countInput.type !== 'hidden' && active;
            countInput.max = String(stockEkor);
            kgInput.disabled = true;
            kgInput.removeAttribute('name');
            const weights = row.querySelectorAll('.berat-ekor');
            weights.forEach((input, weightIndex) => {
                if (active) input.name = `items[${index}][berat_per_ekor][${Array.from(weights).indexOf(input)}]`;
                else input.removeAttribute('name');
                const weight = parseFloat(input.value) || 0;
                const priceLabel = input.parentElement.querySelector('.harga-per-ekor');
                priceLabel.textContent = weight > 0
                    ? `Perkiraan harga ekor ${weightIndex + 1}: ${rupiah(weight * price)}`
                    : '';
            });
            kg = Array.from(weights).reduce((total, input) => total + (parseFloat(input.value) || 0), 0);
            const tooMany = count > stockEkor || kg > stockKg;
            row.querySelector('.stock-error').textContent = tooMany ? 'Jumlah atau berat melebihi stok tersedia.' : '';
        } else {
            kg = parseFloat(kgInput.value) || 0;
            const active = kg > 0;
            if (active) productId.name = `items[${index}][produk_id]`;
            else productId.removeAttribute('name');
            kgInput.name = active ? `items[${index}][jumlah_kg]` : '';
            kgInput.disabled = false;
            kgInput.max = String(stockKg);
            countInput.disabled = true;
            countInput.removeAttribute('name');
            const tooMany = kg > stockKg;
            row.querySelector('.stock-error').textContent = tooMany ? 'Jumlah melebihi stok tersedia.' : '';
        }

        const subtotal = kg * price;
        row.querySelector('.subtotal').textContent = rupiah(subtotal);
        row.dataset.currentKg = String(kg);
        row.dataset.currentSubtotal = String(subtotal);
        return { kg, subtotal };
    }

    function updateTotals() {
        let totalKg = 0;
        let total = 0;
        rows.forEach(row => {
            const item = updateRow(row);
            totalKg += item.kg;
            total += item.subtotal;
        });
        document.getElementById('totalBerat').textContent =
            totalKg.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' kg';
        document.getElementById('totalHarga').textContent = rupiah(total);
    }

    rows.forEach(row => {
        const countInput = row.querySelector('.jumlah-ekor');
        const perEkor = row.dataset.perEkor === '1';

        if (perEkor) {
            if (wholeChickenOnly) {
                const list = row.querySelector('.berat-ekor-list');
                let initialWeights = JSON.parse(list.dataset.initialWeights || '[]');
                if (!initialWeights.length) initialWeights = [''];
                initialWeights.forEach(weight => addBirdWeight(row, weight));

                row.querySelector('.add-bird').addEventListener('click', function () {
                    addBirdWeight(row, '');
                    syncBirdWeights(row);
                });
                list.addEventListener('click', function (event) {
                    if (event.target.classList.contains('remove-bird') &&
                        list.querySelectorAll('.bird-weight-row').length > 1) {
                        event.target.closest('.bird-weight-row').remove();
                        syncBirdWeights(row);
                    }
                });
                syncBirdWeights(row);
            } else {
                countInput.addEventListener('input', function () {
                    const count = Math.max(0, parseInt(countInput.value, 10) || 0);
                    setWeightFields(row, count, count > 0);
                    updateTotals();
                });
            }
        } else {
            row.querySelector('.jumlah-kg').addEventListener('input', updateTotals);
        }

        row.addEventListener('input', function (event) {
            if (event.target.classList.contains('berat-ekor')) updateTotals();
        });

        if (perEkor && !wholeChickenOnly && countInput.value) {
            setWeightFields(row, parseInt(countInput.value, 10) || 0, true);
        }
    });

    updateTotals();
});
</script>

@endsection
