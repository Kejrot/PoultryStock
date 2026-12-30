<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Produk;
use App\Models\StokProduk;
use App\Models\RiwayatAktivitas;

class ProdukController extends Controller
{
    // =========================
    // MENAMPILKAN DATA PRODUK
    // =========================

    public function index()
    {
        $items = Produk::with('stokProduk')
            ->latest()
            ->paginate(12);

        return view('produk.index', compact('items'));
    }

    // =========================
    // TAMBAH PRODUK
    // KHUSUS ADMIN
    // =========================

    public function create()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        return view('produk.create');
    }

    // =========================
    // SIMPAN PRODUK
    // KHUSUS ADMIN
    // =========================

    public function store(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate([
            'nama_produk' => 'required|string|max:100',
            'kategori' => 'nullable|string|max:50',
            'satuan' => 'required|in:kg,ekor',
            'harga_jual' => 'required|numeric|min:0',
            'batas_minimum_kg' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $produk = Produk::create($data);

        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menambahkan produk ' . $produk->nama_produk,
        ]);

        return redirect()->route('produk.index')
            ->with('success', 'Data produk berhasil ditambahkan.');
    }

    // =========================
    // EDIT PRODUK
    // KHUSUS ADMIN
    // =========================

    public function edit(Produk $item)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $stok = StokProduk::where('produk_id', $item->id)->first();

        return view('produk.edit', compact('item', 'stok'));
    }

    // =========================
    // UPDATE PRODUK
    // KHUSUS ADMIN
    // =========================

    public function update(Request $request, Produk $item)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $data = $request->validate([
            'nama_produk' => 'required|string|max:100',
            'kategori' => 'nullable|string|max:50',
            'satuan' => 'required|in:kg,ekor',
            'harga_jual' => 'required|numeric|min:0',
            'batas_minimum_kg' => 'required|numeric|min:0',
            'stok_kg' => 'required|numeric|min:0',
            'stok_ekor' => 'nullable|required_if:satuan,ekor|integer|min:0',
            'keterangan' => 'nullable|string',
        ]);

        DB::transaction(function () use ($data, $item) {
            $stok = StokProduk::where('produk_id', $item->id)
                ->lockForUpdate()
                ->first();

            if ($data['satuan'] !== 'ekor' && ($stok?->jumlah_ekor ?? 0) > 0) {
                throw ValidationException::withMessages([
                    'satuan' => 'Satuan tidak dapat diubah ke kg selama stok ayam utuh masih tercatat dalam ekor.',
                ]);
            }

            $item->update(collect($data)->except(['stok_kg', 'stok_ekor'])->all());

            if ($stok) {
                $stok->jumlah_kg = $data['stok_kg'];
                $stok->jumlah_ekor = $data['satuan'] === 'ekor'
                    ? (int) ($data['stok_ekor'] ?? 0)
                    : 0;
                $stok->save();
            } elseif ((float) $data['stok_kg'] > 0 || (int) ($data['stok_ekor'] ?? 0) > 0) {
                StokProduk::create([
                    'produk_id' => $item->id,
                    'jumlah_kg' => $data['stok_kg'],
                    'jumlah_ekor' => $data['satuan'] === 'ekor'
                        ? (int) $data['stok_ekor']
                        : 0,
                ]);
            }
        });

        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Mengubah produk dan stok ' . $item->nama_produk,
        ]);

        return redirect()->route('produk.index')
            ->with('success', 'Data produk berhasil diperbarui.');
    }

    // =========================
    // HAPUS PRODUK
    // KHUSUS ADMIN
    // =========================

    public function destroy(Produk $item)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        if (
            $item->detailPenjualan()->exists() ||
            $item->stokProduk()->exists() ||
            $item->hasilProduksi()->exists() ||
            $item->kondisiProduk()->exists()
        ) {
            return back()->with(
                'error',
                'Produk tidak dapat dihapus karena sudah memiliki riwayat stok, produksi, atau transaksi.'
            );
        }

        $namaProduk = $item->nama_produk;

        $item->delete();

        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menghapus produk ' . $namaProduk,
        ]);

        return redirect()->route('produk.index')
            ->with('success', 'Data produk berhasil dihapus.');
    }
}
