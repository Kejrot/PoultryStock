<?php
namespace App\Http\Controllers;

use App\Models\BahanBaku;
use Illuminate\Http\Request;
use App\Models\RiwayatAktivitas;

class BahanBakuController extends Controller
{
    public function index()
    {
        $items = BahanBaku::latest()->paginate(12);

        return view('bahan_baku.index', compact('items'));
    }

    public function create()
    {
        return view('bahan_baku.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'jenis_bahan' => 'required|in:ayam_hidup,pendukung',
            'satuan' => 'required|string|max:20',
            'berat_per_ekor_kg' => 'nullable|required_if:jenis_bahan,ayam_hidup|numeric|gt:0',
            'batas_minimum_ekor' => 'nullable|integer|min:0',
            'keterangan' => 'nullable|string',
        ]);

        if ($data['jenis_bahan'] !== 'ayam_hidup') {
            $data['berat_per_ekor_kg'] = null;
        }

        // Stok awal selalu 0
        $data['stok_ekor'] = 0;
        $data['stok_kg'] = 0;
        $data['stok_jumlah'] = 0;

        $item = BahanBaku::create($data);

        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menambahkan bahan baku ' . $item->nama_bahan,
        ]);

        return redirect()->route('bahan_baku.index')
            ->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function edit(BahanBaku $item)
    {
        return view('bahan_baku.edit', compact('item'));
    }

    public function update(Request $request, BahanBaku $item)
    {
        $data = $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'jenis_bahan' => 'required|in:ayam_hidup,pendukung',
            'satuan' => 'required|string|max:20',
            'berat_per_ekor_kg' => 'nullable|required_if:jenis_bahan,ayam_hidup|numeric|gt:0',
            'batas_minimum_ekor' => 'nullable|integer|min:0',
            'stok_ekor' => 'required_if:jenis_bahan,ayam_hidup|integer|min:0',
            'stok_kg' => 'required_if:jenis_bahan,ayam_hidup|numeric|min:0',
            'stok_jumlah' => 'required_if:jenis_bahan,pendukung|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        if ($data['jenis_bahan'] === 'ayam_hidup') {
            $data['stok_jumlah'] = 0;
        } else {
            $data['berat_per_ekor_kg'] = null;
            $data['batas_minimum_ekor'] = 0;
            $data['stok_ekor'] = 0;
            $data['stok_kg'] = 0;
        }

        $stokSebelumnya = [
            'stok_ekor' => $item->stok_ekor,
            'stok_kg' => $item->stok_kg,
            'stok_jumlah' => $item->stok_jumlah,
        ];

        $item->update($data);

        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => sprintf(
                'Mengubah bahan baku %s (stok sebelumnya: %s ekor, %s kg, %s satuan; stok baru: %s ekor, %s kg, %s satuan)',
                $item->nama_bahan,
                $stokSebelumnya['stok_ekor'],
                $stokSebelumnya['stok_kg'],
                $stokSebelumnya['stok_jumlah'],
                $item->stok_ekor,
                $item->stok_kg,
                $item->stok_jumlah
            ),
        ]);

        return redirect()->route('bahan_baku.index')
            ->with('success', 'Bahan baku berhasil diperbarui.');
    }

    public function destroy(BahanBaku $item)
    {
        if (
            $item->detailPenerimaan()->exists() ||
            $item->pemakaianBahanBaku()->exists()
        ) {
            return back()->with(
                'error',
                'Bahan baku tidak dapat dihapus karena sudah digunakan dalam transaksi.'
            );
        }

        $nama = $item->nama_bahan;
        $item->delete();

        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menghapus bahan baku ' . $nama,
        ]);

        return redirect()->route('bahan_baku.index')
            ->with('success', 'Bahan baku berhasil dihapus.');
    }
}


