<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanBaku extends Model 
{
protected $table = 'bahan_baku';

    protected $casts = [
        'berat_per_ekor_kg' => 'decimal:3',
    ];

    protected $guarded = [];

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'bahan_baku_id');
    }

    public function pemakaianBahanBaku(): HasMany
    {
        return $this->hasMany(PemakaianBahanBaku::class, 'bahan_baku_id');
    }
}