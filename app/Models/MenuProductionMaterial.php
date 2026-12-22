<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuProductionMaterial extends Model
{
    use HasFactory;

    protected $table = 'menu_production_materials';

    protected $fillable = [
        'production_id',
        'bahan_baku_id',
        'nama_bahan',
        'qty_digunakan',
        'satuan',
    ];

    protected $casts = [
        'qty_digunakan' => 'float',
    ];

    public function production()
    {
        return $this->belongsTo(MenuProduction::class, 'production_id');
    }

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }
}

