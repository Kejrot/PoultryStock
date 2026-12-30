<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Produksi;
use App\Models\BahanBaku;
use App\Models\Produk;
use App\Models\PemakaianBahanBaku;
use App\Models\HasilProduksi;
use App\Models\StokProduk;
use App\Models\RiwayatAktivitas;

class ProduksiController extends Controller
{
    public function index()
    {
        $items = Produksi::with('hasilProduksi.produk')
            ->latest()
            ->paginate(15);

        return view('produksi_data.index', compact('items'));
    }

    public function create()
    {
        $bahan = BahanBaku::where('jenis_bahan', 'ayam_hidup')
            ->where('is_active', true)
            ->orderBy('nama_bahan')
            ->get();

        $bahanPendukung = BahanBaku::where('jenis_bahan', 'pendukung')
            ->where('is_active', true)
            ->orderBy('nama_bahan')
            ->get();

        $produk = Produk::all();

        return view('produksi_data.create', compact(
            'bahan',
            'bahanPendukung',
            'produk'
        ));
    }

    public function store(Request $request)
    {
        // Mengambil data bahan pendukung.
        // Baris yang seluruhnya kosong akan dilewati.
        $ids = $request->input('bahan_pendukung_id', []);
        $jumlah = $request->input('jumlah_satuan', []);

        $bahanPendukung = [];

        foreach ($ids as $index => $id) {
            $qty = $jumlah[$index] ?? null;

            if (blank($id) && blank($qty)) {
                continue;
            }

            $bahanPendukung[] = [
                'id' => $id,
                'jumlah' => $qty,
            ];
        }

        $request->merge([
            'bahan_pendukung_id' => array_column($bahanPendukung, 'id'),
            'jumlah_satuan' => array_column($bahanPendukung, 'jumlah'),
        ]);

        $data = $request->validate([
            'tanggal' => 'required|date',

            'bahan_baku_id' => 'required|exists:bahan_baku,id',
            'jumlah_ekor' => 'required|integer|min:1',

            'produk_id' => 'required|array|min:1',
            'produk_id.*' => 'required|distinct|exists:produk,id',

            'berat_hasil_kg' => 'required|array|min:1',
            'berat_hasil_kg.*' => 'required|numeric|min:0.01',
            'jumlah_ekor_hasil' => 'nullable|array',
            'jumlah_ekor_hasil.*' => 'nullable|integer|min:0',

            'bahan_pendukung_id' => 'nullable|array',
            'bahan_pendukung_id.*' => 'required|distinct|exists:bahan_baku,id',

            'jumlah_satuan' => 'nullable|array',
            'jumlah_satuan.*' => 'required|numeric|min:0.01',

            'target_produksi_kg' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        if (count($data['produk_id']) !== count($data['berat_hasil_kg'])) {
            throw ValidationException::withMessages([
                'produk_id' => 'Jumlah jenis produk dan berat hasil produksi tidak sesuai.',
            ]);
        }

        $jumlahEkorHasil = $data['jumlah_ekor_hasil'] ?? [];
        $produkHasil = Produk::whereIn('id', $data['produk_id'])
            ->get()
            ->keyBy('id');

        foreach ($data['produk_id'] as $index => $produkId) {
            $jumlahEkor = (int) ($jumlahEkorHasil[$index] ?? 0);

            if ($produkHasil[$produkId]->isSoldPerBird() && $jumlahEkor < 1) {
                throw ValidationException::withMessages([
                    'jumlah_ekor_hasil' => 'Jumlah ekor wajib diisi untuk produk yang dijual per ekor.',
                ]);
            }

            if (!$produkHasil[$produkId]->isSoldPerBird() && $jumlahEkor > 0) {
                throw ValidationException::withMessages([
                    'jumlah_ekor_hasil' => 'Jumlah ekor hanya berlaku untuk produk yang dijual per ekor.',
                ]);
            }
        }

        DB::transaction(function () use ($data) {

            $bahan = BahanBaku::whereKey($data['bahan_baku_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($bahan->jenis_bahan !== 'ayam_hidup') {
                throw ValidationException::withMessages([
                    'bahan_baku_id' => 'Bahan baku utama harus berupa ayam hidup.',
                ]);
            }

            if ((float) $bahan->berat_per_ekor_kg <= 0) {
                throw ValidationException::withMessages([
                    'bahan_baku_id' => 'Isi rata-rata berat per ekor pada data bahan baku ayam terlebih dahulu.',
                ]);
            }

            $totalBahan = round(
                $data['jumlah_ekor'] * (float) $bahan->berat_per_ekor_kg,
                2
            );

            // Memeriksa stok ayam berdasarkan ekor
            if ($bahan->stok_ekor < $data['jumlah_ekor']) {
                throw ValidationException::withMessages([
                    'jumlah_ekor' => 'Stok ayam dalam satuan ekor tidak mencukupi.',
                ]);
            }

            // Memeriksa stok ayam berdasarkan berat
            if ($bahan->stok_kg < $totalBahan) {
                throw ValidationException::withMessages([
                    'jumlah_ekor' => 'Stok berat ayam tidak mencukupi untuk jumlah ekor tersebut.',
                ]);
            }

            $totalHasil = array_sum($data['berat_hasil_kg']);

            $yield = ($totalHasil / $totalBahan) * 100;

            // Membuat data produksi
            $produksi = Produksi::create([
                'kode_produksi' => 'PRD-' . now()->format('YmdHis'),
                'user_id' => auth()->id(),
                'tanggal' => $data['tanggal'],
                'target_produksi_kg' => $data['target_produksi_kg'] ?? 0,
                'total_bahan_kg' => $totalBahan,
                'total_hasil_kg' => $totalHasil,
                'yield_persen' => round($yield, 2),
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            // Mencatat pemakaian ayam
            PemakaianBahanBaku::create([
                'produksi_id' => $produksi->id,
                'bahan_baku_id' => $bahan->id,
                'jumlah_ekor' => $data['jumlah_ekor'],
                'berat_kg' => $totalBahan,
                'jumlah_satuan' => 0,
            ]);

            // Mengurangi stok ayam
            $bahan->decrement('stok_ekor', $data['jumlah_ekor']);
            $bahan->decrement('stok_kg', $totalBahan);

            // Mencatat pemakaian bahan pendukung
            $ids = $data['bahan_pendukung_id'] ?? [];
            $jumlah = $data['jumlah_satuan'] ?? [];

            foreach ($ids as $index => $bahanId) {

                $bahanTambahan = BahanBaku::whereKey($bahanId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($bahanTambahan->jenis_bahan !== 'pendukung') {
                    throw ValidationException::withMessages([
                        'bahan_pendukung_id' =>
                            'Bahan yang dipilih harus berupa bahan pendukung.',
                    ]);
                }

                $jumlahDigunakan = (float) $jumlah[$index];

                if ($bahanTambahan->stok_jumlah < $jumlahDigunakan) {
                    throw ValidationException::withMessages([
                        'jumlah_satuan' =>
                            'Stok ' . $bahanTambahan->nama_bahan .
                            ' tidak mencukupi.',
                    ]);
                }

                PemakaianBahanBaku::create([
                    'produksi_id' => $produksi->id,
                    'bahan_baku_id' => $bahanTambahan->id,
                    'jumlah_ekor' => 0,
                    'berat_kg' => 0,
                    'jumlah_satuan' => $jumlahDigunakan,
                ]);

                // Mengurangi stok bahan pendukung
                $bahanTambahan->decrement(
                    'stok_jumlah',
                    $jumlahDigunakan
                );
            }

            // Menyimpan semua jenis hasil produksi
            foreach ($data['produk_id'] as $index => $produkId) {

                $beratHasil = $data['berat_hasil_kg'][$index];
                $jumlahEkorHasil = (int) ($data['jumlah_ekor_hasil'][$index] ?? 0);

                HasilProduksi::create([
                    'produksi_id' => $produksi->id,
                    'produk_id' => $produkId,
                    'berat_hasil_kg' => $beratHasil,
                    'jumlah_ekor' => $jumlahEkorHasil,
                ]);

                $stok = StokProduk::firstOrCreate(
                    ['produk_id' => $produkId],
                    ['jumlah_kg' => 0, 'jumlah_ekor' => 0]
                );

                $stok->increment('jumlah_kg', $beratHasil);

                if ($jumlahEkorHasil > 0) {
                    $stok->increment('jumlah_ekor', $jumlahEkorHasil);
                }
            }

            // Mencatat aktivitas
            RiwayatAktivitas::create([
                'user_id' => auth()->id(),
                'aktivitas' => 'Mencatat produksi ' . $produksi->kode_produksi,
            ]);
        });

return redirect()
    ->route('produksi-data.index')
    ->with(
        'success',
        'Produksi berhasil dicatat. Stok bahan baku dan stok produk telah diperbarui.'
    );
    }
}