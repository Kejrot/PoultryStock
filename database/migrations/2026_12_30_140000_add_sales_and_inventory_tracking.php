<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bahan_baku', function (Blueprint $table) {
            if (! Schema::hasColumn('bahan_baku', 'berat_per_ekor_kg')) {
                $table->decimal('berat_per_ekor_kg', 8, 3)->nullable();
            }
        });

        Schema::table('suppliers', function (Blueprint $table) {
            if (! Schema::hasColumn('suppliers', 'harga_per_kg')) {
                $table->decimal('harga_per_kg', 12, 2)->default(0);
            }
        });

        Schema::table('stok_produk', function (Blueprint $table) {
            if (! Schema::hasColumn('stok_produk', 'jumlah_ekor')) {
                $table->unsignedInteger('jumlah_ekor')->default(0);
            }
        });

        Schema::table('hasil_produksi', function (Blueprint $table) {
            if (! Schema::hasColumn('hasil_produksi', 'jumlah_ekor')) {
                $table->unsignedInteger('jumlah_ekor')->default(0);
            }
        });

        Schema::table('detail_penjualan', function (Blueprint $table) {
            if (! Schema::hasColumn('detail_penjualan', 'jumlah_ekor')) {
                $table->unsignedInteger('jumlah_ekor')->default(0);
            }

            if (! Schema::hasColumn('detail_penjualan', 'berat_per_ekor')) {
                $table->json('berat_per_ekor')->nullable();
            }
        });

        Schema::table('penjualan', function (Blueprint $table) {
            if (! Schema::hasColumn('penjualan', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 20)->default('tunai');
            }

            if (! Schema::hasColumn('penjualan', 'status_pembayaran')) {
                $table->string('status_pembayaran', 20)->default('lunas');
            }
        });

        DB::table('produk')
            ->whereRaw('LOWER(TRIM(nama_produk)) = ?', ['ayam utuh'])
            ->update(['satuan' => 'ekor']);
    }

    public function down(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            if (Schema::hasColumn('penjualan', 'status_pembayaran')) {
                $table->dropColumn('status_pembayaran');
            }

            if (Schema::hasColumn('penjualan', 'metode_pembayaran')) {
                $table->dropColumn('metode_pembayaran');
            }
        });

        Schema::table('detail_penjualan', function (Blueprint $table) {
            if (Schema::hasColumn('detail_penjualan', 'berat_per_ekor')) {
                $table->dropColumn('berat_per_ekor');
            }

            if (Schema::hasColumn('detail_penjualan', 'jumlah_ekor')) {
                $table->dropColumn('jumlah_ekor');
            }
        });

        Schema::table('hasil_produksi', function (Blueprint $table) {
            if (Schema::hasColumn('hasil_produksi', 'jumlah_ekor')) {
                $table->dropColumn('jumlah_ekor');
            }
        });

        Schema::table('stok_produk', function (Blueprint $table) {
            if (Schema::hasColumn('stok_produk', 'jumlah_ekor')) {
                $table->dropColumn('jumlah_ekor');
            }
        });

        Schema::table('suppliers', function (Blueprint $table) {
            if (Schema::hasColumn('suppliers', 'harga_per_kg')) {
                $table->dropColumn('harga_per_kg');
            }
        });

        Schema::table('bahan_baku', function (Blueprint $table) {
            if (Schema::hasColumn('bahan_baku', 'berat_per_ekor_kg')) {
                $table->dropColumn('berat_per_ekor_kg');
            }
        });
    }
};
