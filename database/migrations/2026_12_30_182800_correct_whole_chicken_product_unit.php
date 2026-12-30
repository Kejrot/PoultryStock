<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('produk')
            ->whereRaw('LOWER(TRIM(nama_produk)) = ?', ['ayam utuh'])
            ->update(['satuan' => 'ekor']);
    }

    public function down(): void {}
};
