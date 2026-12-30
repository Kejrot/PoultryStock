<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\DetailPenerimaan;
use App\Models\DetailPenjualan;
use App\Models\KematianAyam;
use App\Models\KondisiProduk;
use App\Models\Pelanggan;
use App\Models\Penerimaan;
use App\Models\PengeluaranOperasional;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\Produksi;
use App\Models\RiwayatAktivitas;
use App\Models\StokProduk;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'bulan' => 'nullable|date_format:Y-m',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_akhir' => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);

        if (! empty($filters['bulan'])) {
            $tanggalMulai = Carbon::createFromFormat('Y-m', $filters['bulan'])->startOfMonth();
            $tanggalAkhir = $tanggalMulai->copy()->endOfMonth();
        } else {
            [$tanggalMulai, $tanggalAkhir] = $this->dateRange($filters);
        }

        $bulanDipilih = $tanggalMulai->format('Y-m');
        $role = auth()->user()->role;

        if ($role === 'admin') {
            $supplierKg = DetailPenerimaan::query()
                ->join('penerimaan', 'detail_penerimaan.penerimaan_id', '=', 'penerimaan.id')
                ->join('bahan_baku', 'detail_penerimaan.bahan_baku_id', '=', 'bahan_baku.id')
                ->where('bahan_baku.jenis_bahan', 'ayam_hidup')
                ->whereDate('penerimaan.tanggal', '>=', $tanggalMulai->toDateString())
                ->whereDate('penerimaan.tanggal', '<=', $tanggalAkhir->toDateString())
                ->groupBy('penerimaan.supplier_id')
                ->selectRaw('penerimaan.supplier_id as supplier_id, SUM(detail_penerimaan.berat_kg) as total_kg')
                ->get()
                ->keyBy('supplier_id');

            $supplierComparison = Supplier::orderBy('nama_supplier')
                ->get()
                ->each(function (Supplier $supplier) use ($supplierKg) {
                    $supplier->total_kg_dikirim = (float) ($supplierKg[$supplier->id]->total_kg ?? 0);
                });

            $produksiPeriode = Produksi::whereDate('tanggal', '>=', $tanggalMulai->toDateString())
                ->whereDate('tanggal', '<=', $tanggalAkhir->toDateString());
            $produkBermasalahPeriode = KondisiProduk::whereDate('tanggal_catat', '>=', $tanggalMulai->toDateString())
                ->whereDate('tanggal_catat', '<=', $tanggalAkhir->toDateString());

            $data = [
                'totalBahanBaku' => BahanBaku::sum('stok_kg'),
                'totalEkor' => BahanBaku::where('jenis_bahan', 'ayam_hidup')->sum('stok_ekor'),
                'totalProdukJadi' => StokProduk::sum('jumlah_kg'),
                'totalSupplier' => Supplier::count(),
                'totalPelangganAktif' => Pelanggan::where('is_active', true)->count(),
                'totalPenerimaan' => Penerimaan::count(),
                'totalPenjualan' => Penjualan::count(),
                'totalPenjualanPeriode' => Penjualan::whereDate('tanggal', '>=', $tanggalMulai->toDateString())
                    ->whereDate('tanggal', '<=', $tanggalAkhir->toDateString())
                    ->sum('total_harga'),
                'totalProduksiPeriode' => (clone $produksiPeriode)->count(),
                'hasilProduksiPeriode' => (float) (clone $produksiPeriode)->sum('total_hasil_kg'),
                'totalProdukBermasalahPeriode' => (clone $produkBermasalahPeriode)->count(),
                'supplierComparison' => $supplierComparison,
                'tanggalMulai' => $tanggalMulai->toDateString(),
                'tanggalAkhir' => $tanggalAkhir->toDateString(),
                'bulanDipilih' => $bulanDipilih,
                'aktivitas' => RiwayatAktivitas::with('user')
                    ->latest('tanggal_aktivitas')
                    ->take(8)
                    ->get(),
            ];

            $view = 'admin.dashboard';
        } elseif ($role === 'produksi') {
            $awalBulan = now()->startOfMonth()->toDateString();
            $akhirBulan = now()->endOfMonth()->toDateString();

            $penerimaanAyam = DetailPenerimaan::whereHas('penerimaan', function ($query) use ($awalBulan, $akhirBulan) {
                $query->whereDate('tanggal', '>=', $awalBulan)
                    ->whereDate('tanggal', '<=', $akhirBulan);
            })->whereHas('bahanBaku', function ($query) {
                $query->where('jenis_bahan', 'ayam_hidup');
            });

            $ayamMatiBulanIni = KematianAyam::query()
                ->join('detail_penerimaan', 'kematian_ayam.detail_penerimaan_id', '=', 'detail_penerimaan.id')
                ->join('bahan_baku', 'detail_penerimaan.bahan_baku_id', '=', 'bahan_baku.id')
                ->where('bahan_baku.jenis_bahan', 'ayam_hidup')
                ->whereDate('kematian_ayam.tanggal_catat', '>=', $awalBulan)
                ->whereDate('kematian_ayam.tanggal_catat', '<=', $akhirBulan)
                ->sum('kematian_ayam.jumlah_mati');

            $produksiBulanIni = Produksi::whereDate('tanggal', '>=', $awalBulan)
                ->whereDate('tanggal', '<=', $akhirBulan);

            $data = [
                'totalBahanBaku' => BahanBaku::sum('stok_kg'),
                'totalEkor' => BahanBaku::where('jenis_bahan', 'ayam_hidup')->sum('stok_ekor'),
                'totalProdukJadi' => StokProduk::sum('jumlah_kg'),
                'totalProduksi' => Produksi::count(),
                'ayamDiterimaBulanIni' => (int) (clone $penerimaanAyam)->sum('jumlah_ekor'),
                'ayamMatiBulanIni' => (int) $ayamMatiBulanIni,
                'beratAyamDiterimaBulanIni' => (float) (clone $penerimaanAyam)->sum('berat_kg'),
                'produksiBulanIni' => (clone $produksiBulanIni)->count(),
                'hasilProduksiBulanIni' => (float) (clone $produksiBulanIni)->sum('total_hasil_kg'),
                'produkRusakBulanIni' => (float) KondisiProduk::whereDate('tanggal_catat', '>=', $awalBulan)
                    ->whereDate('tanggal_catat', '<=', $akhirBulan)
                    ->sum('berat_produk_kg'),
                'totalProdukBermasalah' => KondisiProduk::count(),
                'recentProductions' => Produksi::with('hasilProduksi.produk')
                    ->latest('tanggal')
                    ->take(5)
                    ->get(),
                'aktivitas' => RiwayatAktivitas::with('user')
                    ->latest('tanggal_aktivitas')
                    ->take(8)
                    ->get(),
            ];

            $view = 'produksi.dashboard';
        } elseif ($role === 'owner') {
            $awal = $tanggalMulai->toDateString();
            $akhir = $tanggalAkhir->toDateString();

            $stokAyamMenipis = BahanBaku::where('jenis_bahan', 'ayam_hidup')
                ->where('batas_minimum_ekor', '>', 0)
                ->whereColumn('stok_ekor', '<=', 'batas_minimum_ekor')
                ->get();

            $stokProdukMenipis = Produk::withSum('stokProduk as total_stok_kg', 'jumlah_kg')
                ->get()
                ->filter(function ($produk) {
                    return $produk->batas_minimum_kg > 0 &&
                        ($produk->total_stok_kg ?? 0) <= $produk->batas_minimum_kg;
                });

            $penjualanPeriode = Penjualan::whereDate('tanggal', '>=', $awal)
                ->whereDate('tanggal', '<=', $akhir);
            $penjualan = (clone $penjualanPeriode)->get(['tanggal', 'total_harga']);
            $penjualanProduk = DetailPenjualan::with('produk')
                ->whereHas('penjualan', function ($query) use ($awal, $akhir) {
                    $query->whereDate('tanggal', '>=', $awal)
                        ->whereDate('tanggal', '<=', $akhir);
                })
                ->select(
                    'produk_id',
                    DB::raw('SUM(subtotal) as total_penjualan'),
                    DB::raw('SUM(jumlah_kg) as total_kg'),
                    DB::raw('SUM(jumlah_ekor) as total_ekor')
                )
                ->groupBy('produk_id')
                ->orderByDesc('total_penjualan')
                ->limit(5)
                ->get();

            $data = [
                'totalPenjualanBulanIni' => (clone $penjualanPeriode)->sum('total_harga'),
                'totalPengeluaranBulanIni' => PengeluaranOperasional::whereDate('tanggal', '>=', $awal)
                    ->whereDate('tanggal', '<=', $akhir)
                    ->sum('jumlah'),
                'salesChart' => $this->salesChart($penjualan, $tanggalMulai, $tanggalAkhir),
                'bestSellingProducts' => $penjualanProduk,
                'tanggalMulai' => $awal,
                'tanggalAkhir' => $akhir,
                'bulanDipilih' => $bulanDipilih,
                'stokAyamMenipis' => $stokAyamMenipis,
                'stokProdukMenipis' => $stokProdukMenipis,
                'totalBahanBaku' => BahanBaku::sum('stok_kg'),
                'totalEkor' => BahanBaku::where('jenis_bahan', 'ayam_hidup')->sum('stok_ekor'),
                'totalProdukJadi' => StokProduk::sum('jumlah_kg'),
                'totalProduksiPeriode' => Produksi::whereDate('tanggal', '>=', $awal)
                    ->whereDate('tanggal', '<=', $akhir)
                    ->count(),
                'hasilProduksiPeriode' => (float) Produksi::whereDate('tanggal', '>=', $awal)
                    ->whereDate('tanggal', '<=', $akhir)
                    ->sum('total_hasil_kg'),
                'totalProdukBermasalahPeriode' => KondisiProduk::whereDate('tanggal_catat', '>=', $awal)
                    ->whereDate('tanggal_catat', '<=', $akhir)
                    ->count(),
                'aktivitas' => RiwayatAktivitas::with('user')
                    ->latest('tanggal_aktivitas')
                    ->take(8)
                    ->get(),
            ];

            $view = 'owner.dashboard';
        } else {
            abort(403);
        }

        return view($view, $data);
    }

    private function dateRange(array $filters): array
    {
        if (empty($filters['tanggal_mulai']) && empty($filters['tanggal_akhir'])) {
            return [now()->startOfMonth(), now()->endOfMonth()];
        }

        $start = $filters['tanggal_mulai'] ?? $filters['tanggal_akhir'];
        $end = $filters['tanggal_akhir'] ?? $filters['tanggal_mulai'];

        return [
            Carbon::parse($start)->startOfDay(),
            Carbon::parse($end)->endOfDay(),
        ];
    }

    private function salesChart($sales, Carbon $start, Carbon $end): array
    {
        $monthly = $start->diffInDays($end) > 62;
        $salesByPeriod = $sales
            ->groupBy(function ($sale) use ($monthly) {
                return Carbon::parse($sale->tanggal)->format($monthly ? 'Y-m' : 'Y-m-d');
            })
            ->map(fn ($rows) => (float) $rows->sum('total_harga'));

        $labels = [];
        $values = [];
        $cursor = $monthly ? $start->copy()->startOfMonth() : $start->copy()->startOfDay();
        $last = $monthly ? $end->copy()->startOfMonth() : $end->copy()->startOfDay();

        while ($cursor <= $last) {
            $key = $cursor->format($monthly ? 'Y-m' : 'Y-m-d');
            $labels[] = $monthly ? $cursor->translatedFormat('M Y') : $cursor->format('d/m');
            $values[] = $salesByPeriod[$key] ?? 0;

            if ($monthly) {
                $cursor->addMonth();
            } else {
                $cursor->addDay();
            }
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'monthly' => $monthly,
        ];
    }
}
