<?php

namespace App\Http\Controllers;

use App\Models\DetailPenjualan;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\RiwayatAktivitas;
use App\Models\StokProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PenjualanController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'tanggal_mulai' => 'nullable|date',
            'tanggal_akhir' => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);

        $items = Penjualan::with([
            'pelanggan',
            'user',
            'detailPenjualan.produk',
        ])
            ->when($request->filled('tanggal_mulai'), function ($query) use ($request) {
                $query->whereDate('tanggal', '>=', $request->tanggal_mulai);
            })
            ->when($request->filled('tanggal_akhir'), function ($query) use ($request) {
                $query->whereDate('tanggal', '<=', $request->tanggal_akhir);
            })
            ->latest('tanggal')
            ->paginate(15)
            ->withQueryString();

        return view('penjualan.index', compact('items'));
    }

    public function create()
    {
        return $this->transactionForm();
    }

    public function createWholeChicken()
    {
        return $this->transactionForm(true);
    }

    private function transactionForm(bool $wholeChickenOnly = false)
    {
        $pelanggan = Pelanggan::where('is_active', true)
            ->orderBy('nama_perusahaan')
            ->get();
        $produkQuery = Produk::query()->orderBy('nama_produk');

        if ($wholeChickenOnly) {
            $produkQuery->where('satuan', 'ekor');
        } else {
            $produkQuery->where('satuan', '!=', 'ekor');
        }

        $produk = $produkQuery->get();
        $stok = StokProduk::whereIn('produk_id', $produk->pluck('id'))
            ->get()
            ->keyBy('produk_id');

        return view('penjualan.create', compact('pelanggan', 'produk', 'stok', 'wholeChickenOnly'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pelanggan_id' => 'nullable|exists:pelanggan,id',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string',
            'metode_pembayaran' => 'required|in:tunai,transfer,qris',
            'items' => 'required|array|min:1',
            'items.*.produk_id' => 'required|distinct|exists:produk,id',
            'items.*.jumlah_kg' => 'nullable|numeric|gt:0',
            'items.*.jumlah_ekor' => 'nullable|integer|min:0',
            'items.*.berat_per_ekor' => 'nullable|array',
            'items.*.berat_per_ekor.*' => 'required|numeric|gt:0',
        ]);

        $produkById = Produk::whereIn(
            'id',
            collect($data['items'])->pluck('produk_id')
        )->get()->keyBy('id');

        $detailItems = [];

        foreach ($data['items'] as $index => $item) {
            $produk = $produkById[$item['produk_id']];

            if ((float) $produk->harga_jual <= 0) {
                throw ValidationException::withMessages([
                    "items.$index.produk_id" => 'Harga jual '.$produk->nama_produk.' belum diatur. Perbarui harga di Data Produk sebelum membuat transaksi.',
                ]);
            }

            if ($produk->isSoldPerBird()) {
                $weights = array_map(
                    'floatval',
                    $item['berat_per_ekor'] ?? []
                );
                $jumlahEkor = (int) ($item['jumlah_ekor'] ?? 0);

                if ($jumlahEkor < 1 || count($weights) !== $jumlahEkor) {
                    throw ValidationException::withMessages([
                        "items.$index.berat_per_ekor" => 'Masukkan berat aktual untuk setiap ekor ayam utuh.',
                    ]);
                }

                $jumlahKg = round(array_sum($weights), 2);
            } else {
                $jumlahKg = (float) ($item['jumlah_kg'] ?? 0);
                $jumlahEkor = 0;
                $weights = [];

                if ($jumlahKg <= 0) {
                    throw ValidationException::withMessages([
                        "items.$index.jumlah_kg" => 'Jumlah kg produk wajib lebih dari 0.',
                    ]);
                }
            }

            $detailItems[] = [
                'produk' => $produk,
                'jumlah_kg' => $jumlahKg,
                'jumlah_ekor' => $jumlahEkor,
                'berat_per_ekor' => $weights ?: null,
                'harga_per_kg' => (float) $produk->harga_jual,
                'subtotal' => $jumlahKg * (float) $produk->harga_jual,
            ];
        }

        DB::transaction(function () use ($data, $detailItems) {
            $totalHarga = 0;

            foreach ($detailItems as &$item) {
                $stok = StokProduk::where('produk_id', $item['produk']->id)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $stok ||
                    (float) $stok->jumlah_kg < $item['jumlah_kg'] ||
                    (int) $stok->jumlah_ekor < $item['jumlah_ekor']
                ) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Stok '.$item['produk']->nama_produk.' tidak mencukupi.',
                        ],
                    ]);
                }

                $item['stok'] = $stok;
                $totalHarga += $item['subtotal'];
            }
            unset($item);

            $penjualan = Penjualan::create([
                'kode_penjualan' => 'TRX-'.now()->format('YmdHis')
                    .'-'.strtoupper(Str::random(4)),
                'pelanggan_id' => $data['pelanggan_id'] ?? null,
                'user_id' => auth()->id(),
                'tanggal' => $data['tanggal'],
                'total_harga' => $totalHarga,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'status_pembayaran' => 'lunas',
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            foreach ($detailItems as $item) {
                DetailPenjualan::create([
                    'penjualan_id' => $penjualan->id,
                    'produk_id' => $item['produk']->id,
                    'jumlah_kg' => $item['jumlah_kg'],
                    'jumlah_ekor' => $item['jumlah_ekor'],
                    'berat_per_ekor' => $item['berat_per_ekor'],
                    'harga_per_kg' => $item['harga_per_kg'],
                    'subtotal' => $item['subtotal'],
                ]);

                $item['stok']->decrement('jumlah_kg', $item['jumlah_kg']);

                if ($item['jumlah_ekor'] > 0) {
                    $item['stok']->decrement('jumlah_ekor', $item['jumlah_ekor']);
                }
            }

            RiwayatAktivitas::create([
                'user_id' => auth()->id(),
                'aktivitas' => 'Mencatat transaksi '.$penjualan->kode_penjualan,
            ]);
        });

        return redirect()->route('penjualan.index')
            ->with('success', 'Transaksi berhasil disimpan dan pembayaran dicatat lunas.');
    }

    public function receipt(Penjualan $penjualan)
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'owner'], true), 403);

        $penjualan->load([
            'pelanggan',
            'user',
            'detailPenjualan.produk',
        ]);

        return view('penjualan.struk', compact('penjualan'));
    }
}
