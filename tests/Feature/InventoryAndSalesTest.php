<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\DetailPenerimaan;
use App\Models\DetailPenjualan;
use App\Models\KematianAyam;
use App\Models\Penerimaan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\Produksi;
use App\Models\StokProduk;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\ProdukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAndSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_seeder_uses_bird_unit_for_whole_chicken(): void
    {
        $this->seed(ProdukSeeder::class);

        $this->assertDatabaseHas('produk', [
            'nama_produk' => 'Ayam Utuh',
            'satuan' => 'ekor',
        ]);
    }

    public function test_receiving_weight_is_calculated_from_live_birds_and_master_average(): void
    {
        $staff = $this->user('produksi');
        $supplier = Supplier::create([
            'nama_supplier' => 'Supplier Test',
            'harga_per_kg' => 28000,
        ]);
        $bahan = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'satuan' => 'ekor',
            'berat_per_ekor_kg' => 1.25,
            'stok_ekor' => 0,
            'stok_kg' => 0,
            'stok_jumlah' => 0,
            'batas_minimum_ekor' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($staff)->post(route('penerimaan.store'), [
            'supplier_id' => $supplier->id,
            'bahan_baku_id' => $bahan->id,
            'tanggal' => '2026-12-30',
            'jumlah_ekor' => 10,
            'jumlah_mati' => 2,
            'berat_kg' => 999,
        ]);

        $response->assertRedirect(route('penerimaan.index'));
        $this->assertDatabaseHas('detail_penerimaan', [
            'jumlah_ekor' => 10,
            'jumlah_mati' => 2,
            'berat_kg' => 10,
        ]);
        $this->assertDatabaseHas('bahan_baku', [
            'id' => $bahan->id,
            'stok_ekor' => 8,
            'stok_kg' => 10,
        ]);
    }

    public function test_whole_chicken_sale_uses_actual_weights_and_product_price(): void
    {
        $admin = $this->user('admin');
        $produk = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'ekor',
            'harga_jual' => 35000,
            'batas_minimum_kg' => 0,
        ]);
        Produk::create([
            'nama_produk' => 'Ceker Ayam',
            'kategori' => 'Potongan',
            'satuan' => 'kg',
            'harga_jual' => 18000,
            'batas_minimum_kg' => 0,
        ]);
        $stok = StokProduk::create([
            'produk_id' => $produk->id,
            'jumlah_kg' => 5,
            'jumlah_ekor' => 3,
        ]);

        $this->actingAs($admin)
            ->get(route('penjualan.ayam-utuh.create'))
            ->assertOk()
            ->assertSee('Transaksi Ayam Utuh')
            ->assertSee('Ayam Utuh')
            ->assertDontSee('Ceker Ayam')
            ->assertSee('Metode Pembayaran')
            ->assertSee('beratAyamUtuhOptions')
            ->assertSee('value="1.5"', false)
            ->assertSee('+ Tambah 1 ekor')
            ->assertSee('Harga setiap ekor dihitung otomatis');

        $this->get(route('penjualan.create'))
            ->assertOk()
            ->assertSee('Ceker Ayam')
            ->assertDontSee('Ayam Utuh');

        $this->get(route('produk.index'))
            ->assertOk()
            ->assertSee('ekor')
            ->assertSee('Berat ditentukan saat transaksi.')
            ->assertDontSee('1,00 kg');

        $response = $this->actingAs($admin)->post(route('penjualan.store'), [
            'tanggal' => '2026-12-30',
            'metode_pembayaran' => 'transfer',
            'items' => [[
                'produk_id' => $produk->id,
                'jumlah_ekor' => 2,
                'berat_per_ekor' => [1.2, 1.4],
                'harga_per_kg' => 1,
            ]],
        ]);

        $response->assertRedirect(route('penjualan.index'));
        $penjualan = Penjualan::firstOrFail();
        $detail = DetailPenjualan::firstOrFail();

        $this->assertEquals(91000, (float) $penjualan->total_harga);
        $this->assertEquals(2.6, (float) $detail->jumlah_kg);
        $this->assertEquals(35000, (float) $detail->harga_per_kg);
        $this->assertEquals([1.2, 1.4], $detail->berat_per_ekor);
        $this->assertSame('lunas', $penjualan->status_pembayaran);
        $this->assertSame('transfer', $penjualan->metode_pembayaran);
        $this->assertEquals(1, $stok->fresh()->jumlah_ekor);
        $this->assertEquals(2.4, (float) $stok->fresh()->jumlah_kg);

        $this->get(route('penjualan.struk', $penjualan))
            ->assertOk()
            ->assertSee('Ekor 1: 1,20 kg')
            ->assertSee('Ekor 2: 1,40 kg')
            ->assertSee('Transfer')
            ->assertSee('Lunas')
            ->assertSee('Rp 91.000');
    }

    public function test_sale_is_rejected_when_product_price_is_not_configured(): void
    {
        $admin = $this->user('admin');
        $produk = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'ekor',
            'harga_jual' => 0,
            'batas_minimum_kg' => 0,
        ]);
        StokProduk::create([
            'produk_id' => $produk->id,
            'jumlah_kg' => 3,
            'jumlah_ekor' => 2,
        ]);

        $this->actingAs($admin)
            ->from(route('penjualan.ayam-utuh.create'))
            ->post(route('penjualan.store'), [
                'tanggal' => now()->toDateString(),
                'metode_pembayaran' => 'tunai',
                'items' => [[
                    'produk_id' => $produk->id,
                    'jumlah_ekor' => 1,
                    'berat_per_ekor' => [1.2],
                ]],
            ])
            ->assertRedirect(route('penjualan.ayam-utuh.create'))
            ->assertSessionHasErrors('items.0.produk_id');

        $this->assertDatabaseCount('penjualan', 0);
    }

    public function test_admin_can_change_product_price_from_edit_action(): void
    {
        $admin = $this->user('admin');
        $produk = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'ekor',
            'harga_jual' => 18000,
            'batas_minimum_kg' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('produk.edit', $produk))
            ->assertOk()
            ->assertSee('Harga Jual (Rp/Kg)')
            ->assertSee('name="harga_jual"', false);

        $this->put(route('produk.update', $produk), [
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'ekor',
            'harga_jual' => 22000,
            'batas_minimum_kg' => 0,
            'stok_kg' => 0,
            'stok_ekor' => 0,
        ])->assertRedirect(route('produk.index'));

        $this->assertDatabaseHas('produk', [
            'id' => $produk->id,
            'harga_jual' => 22000,
        ]);
    }

    public function test_production_calculates_input_weight_and_tracks_whole_chicken_output_count(): void
    {
        $staff = $this->user('produksi');
        $bahan = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'satuan' => 'ekor',
            'berat_per_ekor_kg' => 1.25,
            'stok_ekor' => 10,
            'stok_kg' => 12.5,
            'stok_jumlah' => 0,
            'batas_minimum_ekor' => 0,
            'is_active' => true,
        ]);
        $produk = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'ekor',
            'harga_jual' => 35000,
            'batas_minimum_kg' => 0,
        ]);

        $response = $this->actingAs($staff)->post(route('produksi-data.store'), [
            'tanggal' => '2026-12-30',
            'bahan_baku_id' => $bahan->id,
            'jumlah_ekor' => 2,
            'produk_id' => [$produk->id],
            'berat_hasil_kg' => [2.2],
            'jumlah_ekor_hasil' => [2],
        ]);

        $response->assertRedirect(route('produksi-data.index'));
        $this->assertEquals(2.5, (float) Produksi::firstOrFail()->total_bahan_kg);
        $this->assertEquals(8, $bahan->fresh()->stok_ekor);
        $this->assertEquals(10, (float) $bahan->fresh()->stok_kg);
        $this->assertEquals(2, $produk->stokProduk()->firstOrFail()->jumlah_ekor);
        $this->assertEquals(2.2, (float) $produk->stokProduk()->firstOrFail()->jumlah_kg);
    }

    public function test_admin_can_edit_live_chicken_count_and_weight_in_raw_material_form(): void
    {
        $admin = $this->user('admin');
        $bahan = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'satuan' => 'ekor',
            'berat_per_ekor_kg' => 1.25,
            'stok_ekor' => 8,
            'stok_kg' => 10,
            'stok_jumlah' => 0,
            'batas_minimum_ekor' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('bahan_baku.update', $bahan), [
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'satuan' => 'ekor',
            'berat_per_ekor_kg' => 1.25,
            'batas_minimum_ekor' => 0,
            'stok_ekor' => 12,
            'stok_kg' => 17.4,
            'stok_jumlah' => 0,
        ]);

        $response->assertRedirect(route('bahan_baku.index'));
        $this->assertDatabaseHas('bahan_baku', [
            'id' => $bahan->id,
            'stok_ekor' => 12,
            'stok_kg' => 17.4,
        ]);
    }

    public function test_admin_can_edit_supporting_material_quantity(): void
    {
        $admin = $this->user('admin');
        $bahan = BahanBaku::create([
            'nama_bahan' => 'Plastik',
            'jenis_bahan' => 'pendukung',
            'satuan' => 'pcs',
            'stok_ekor' => 0,
            'stok_kg' => 0,
            'stok_jumlah' => 3,
            'batas_minimum_ekor' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('bahan_baku.update', $bahan), [
            'nama_bahan' => 'Plastik',
            'jenis_bahan' => 'pendukung',
            'satuan' => 'pcs',
            'stok_jumlah' => 25,
        ]);

        $response->assertRedirect(route('bahan_baku.index'));
        $this->assertDatabaseHas('bahan_baku', [
            'id' => $bahan->id,
            'stok_jumlah' => 25,
            'stok_ekor' => 0,
            'stok_kg' => 0,
        ]);
    }

    public function test_production_dashboard_loads_monthly_death_count_from_receiving_detail(): void
    {
        $staff = $this->user('produksi');
        $supplier = Supplier::create([
            'nama_supplier' => 'Supplier Dashboard',
            'harga_per_kg' => 28000,
        ]);
        $bahan = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'satuan' => 'ekor',
            'berat_per_ekor_kg' => 1.25,
            'stok_ekor' => 8,
            'stok_kg' => 10,
            'stok_jumlah' => 0,
            'batas_minimum_ekor' => 0,
            'is_active' => true,
        ]);
        $penerimaan = Penerimaan::create([
            'kode_penerimaan' => 'TRM-DASHBOARD-001',
            'supplier_id' => $supplier->id,
            'user_id' => $staff->id,
            'tanggal' => now()->toDateString(),
        ]);
        $detail = DetailPenerimaan::create([
            'penerimaan_id' => $penerimaan->id,
            'bahan_baku_id' => $bahan->id,
            'jumlah_ekor' => 10,
            'jumlah_mati' => 2,
            'berat_kg' => 10,
            'jumlah_satuan' => 0,
        ]);
        KematianAyam::create([
            'detail_penerimaan_id' => $detail->id,
            'jumlah_mati' => 2,
            'tanggal_catat' => now()->toDateString(),
            'user_id' => $staff->id,
        ]);
        Produksi::create([
            'kode_produksi' => 'PRD-DASHBOARD-001',
            'user_id' => $staff->id,
            'tanggal' => now()->toDateString(),
            'target_produksi_kg' => 10,
            'total_bahan_kg' => 10,
            'total_hasil_kg' => 8,
            'yield_persen' => 80,
        ]);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 ekor mati')
            ->assertSee(now()->format('d/m/Y'));
    }

    public function test_owner_can_filter_dashboard_and_transaction_report_by_date(): void
    {
        $owner = $this->user('owner');
        $produk = Produk::create([
            'nama_produk' => 'Ayam Utuh',
            'kategori' => 'Utuh',
            'satuan' => 'ekor',
            'harga_jual' => 35000,
            'batas_minimum_kg' => 0,
        ]);
        $penjualan = Penjualan::create([
            'kode_penjualan' => 'TRX-TEST-001',
            'user_id' => $owner->id,
            'tanggal' => '2026-12-30',
            'total_harga' => 91000,
            'metode_pembayaran' => 'transfer',
            'status_pembayaran' => 'lunas',
        ]);
        DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'produk_id' => $produk->id,
            'jumlah_kg' => 2.6,
            'jumlah_ekor' => 2,
            'berat_per_ekor' => [1.2, 1.4],
            'harga_per_kg' => 35000,
            'subtotal' => 91000,
        ]);

        $range = [
            'tanggal_mulai' => '2026-12-30',
            'tanggal_akhir' => '2026-12-30',
        ];

        $this->actingAs($owner)
            ->get(route('dashboard', $range))
            ->assertOk()
            ->assertSee('Ayam Utuh')
            ->assertSee('91.000');

        $this->get(route('laporan.index', $range + ['tab' => 'laporan-transaksi']))
            ->assertOk()
            ->assertSee('TRX-TEST-001')
            ->assertSee('Transfer')
            ->assertSee('Ayam Utuh');
    }

    public function test_owner_and_admin_can_filter_dashboard_production_by_month(): void
    {
        $owner = $this->user('owner');
        $admin = $this->user('admin');

        Produksi::create([
            'kode_produksi' => 'PRD-MONTH-001',
            'user_id' => $admin->id,
            'tanggal' => '2026-11-15',
            'target_produksi_kg' => 20,
            'total_bahan_kg' => 22,
            'total_hasil_kg' => 20,
            'yield_persen' => 90.91,
        ]);
        Produksi::create([
            'kode_produksi' => 'PRD-MONTH-002',
            'user_id' => $admin->id,
            'tanggal' => '2026-12-10',
            'target_produksi_kg' => 5,
            'total_bahan_kg' => 6,
            'total_hasil_kg' => 5,
            'yield_persen' => 83.33,
        ]);
        Produksi::create([
            'kode_produksi' => 'PRD-MONTH-003',
            'user_id' => $admin->id,
            'tanggal' => '2026-12-20',
            'target_produksi_kg' => 7,
            'total_bahan_kg' => 8,
            'total_hasil_kg' => 7,
            'yield_persen' => 87.5,
        ]);

        foreach ([$owner, $admin] as $user) {
            $this->actingAs($user)
                ->get(route('dashboard', ['bulan' => '2026-12']))
                ->assertOk()
                ->assertSee('value="2026-12"', false)
                ->assertSee('Produksi Bulan Dipilih')
                ->assertSee('2 kali')
                ->assertSee('12,00', false);

            $this->get(route('dashboard', ['bulan' => '2026-11']))
                ->assertOk()
                ->assertSee('value="2026-11"', false)
                ->assertSee('1 kali')
                ->assertSee('20,00', false);
        }
    }

    public function test_admin_dashboard_compares_supplier_price_and_received_weight_for_date_range(): void
    {
        $admin = $this->user('admin');
        $supplier = Supplier::create([
            'nama_supplier' => 'Peternak Test',
            'harga_per_kg' => 28500,
        ]);
        $bahan = BahanBaku::create([
            'nama_bahan' => 'Ayam Hidup',
            'jenis_bahan' => 'ayam_hidup',
            'satuan' => 'ekor',
            'berat_per_ekor_kg' => 1.2,
            'stok_ekor' => 8,
            'stok_kg' => 9.6,
            'stok_jumlah' => 0,
            'batas_minimum_ekor' => 0,
            'is_active' => true,
        ]);
        $penerimaan = Penerimaan::create([
            'kode_penerimaan' => 'TRM-TEST-001',
            'supplier_id' => $supplier->id,
            'user_id' => $admin->id,
            'tanggal' => '2026-12-30',
        ]);
        DetailPenerimaan::create([
            'penerimaan_id' => $penerimaan->id,
            'bahan_baku_id' => $bahan->id,
            'jumlah_ekor' => 8,
            'jumlah_mati' => 0,
            'berat_kg' => 9.6,
            'jumlah_satuan' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', [
                'tanggal_mulai' => '2026-12-30',
                'tanggal_akhir' => '2026-12-30',
            ]))
            ->assertOk()
            ->assertSee('Peternak Test')
            ->assertSee('28.500')
            ->assertSee('9,60 kg');
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'nama' => ucfirst($role),
            'username' => 'test-'.$role,
            'email' => $role.'@example.test',
            'password' => 'password123',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
