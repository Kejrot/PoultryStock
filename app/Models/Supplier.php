<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model 
{
 protected $table = 'suppliers';

    protected $guarded = [];

     protected $casts = [
         'harga_per_kg' => 'decimal:2',
     ];

    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'supplier_id');
    }
}