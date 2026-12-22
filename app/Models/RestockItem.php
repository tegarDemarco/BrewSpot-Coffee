<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RestockItem extends Model
{
    use HasFactory;

    protected $table = 'restock_items';

    protected $fillable = [
        'restock_id',
        'item_type',
        'menu_id',
        'bahan_baku_id',
        'nama_item',
        'qty',
        'satuan',
    ];

    protected $casts = [
        'qty' => 'float',
    ];

    public function restock()
    {
        return $this->belongsTo(Restock::class, 'restock_id');
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }
}

