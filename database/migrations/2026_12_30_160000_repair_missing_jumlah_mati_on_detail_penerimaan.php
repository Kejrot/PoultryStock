<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('detail_penerimaan', 'jumlah_mati')) {
            Schema::table('detail_penerimaan', function (Blueprint $table) {
                $table->unsignedInteger('jumlah_mati')->default(0)->after('jumlah_ekor');
            });
        }
    }

    public function down(): void
    {
        // Keep the repaired column to avoid discarding mortality data.
    }
};
