<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Menu extends Model {
    use HasFactory;
    protected $fillable = ['nama_menu','deskripsi','harga','stok_produksi','stok_minimum','kategori','is_active','gambar'];
    protected $casts    = ['is_active'=>'boolean','harga'=>'float','stok_produksi'=>'float','stok_minimum'=>'float'];

    public function saleDetails()  { return $this->hasMany(SaleDetail::class); }
    public function productions()  { return $this->hasMany(MenuProduction::class, 'menu_id'); }
    public function scopeAktif($q) { return $q->where('is_active', true); }
    public function getIsLowStockAttribute(): bool { return $this->stok_produksi <= $this->stok_minimum; }
}
