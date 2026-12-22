<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MenuProduction extends Model
{
    use HasFactory;

    protected $table = 'menu_productions';

    protected $fillable = [
        'kode_produksi',
        'barista_id',
        'menu_id',
        'qty_hasil',
        'satuan',
        'stok_ditambahkan',
        'bahan_dipotong',
        'status',
        'catatan',
        'waktu_produksi',
        'waktu_selesai',
    ];

    protected $casts = [
        'qty_hasil' => 'float',
        'stok_ditambahkan' => 'boolean',
        'bahan_dipotong' => 'boolean',
        'waktu_produksi' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $prod) {
            if (! $prod->kode_produksi) {
                $prod->kode_produksi = 'PRD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            }
            if (! $prod->waktu_produksi) {
                $prod->waktu_produksi = now();
            }
        });
    }

    public function barista()
    {
        return $this->belongsTo(User::class, 'barista_id');
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    public function materials()
    {
        return $this->hasMany(MenuProductionMaterial::class, 'production_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'diproses' => 'Sedang Diproduksi',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'diproses' => 'badge-blue',
            'selesai' => 'badge-green',
            'dibatalkan' => 'badge-red',
            default => 'badge-gray',
        };
    }

    /**
     * Finalize production atomically: add qty_hasil to menus.stok_produksi and deduct consumed bahan_baku.
     *
     * @return array<int, string> Low stock warnings for bahan baku that fell at/below minimum.
     */
    public function completeProduction(): array
    {
        $lowStockWarnings = [];

        DB::transaction(function () use (&$lowStockWarnings) {
            $locked = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'selesai') {
                return;
            }

            $locked->load('materials');

            if (! $locked->stok_ditambahkan) {
                $menu = Menu::whereKey($locked->menu_id)->lockForUpdate()->first();
                if ($menu) {
                    $menu->update([
                        'stok_produksi' => (float) $menu->stok_produksi + (float) $locked->qty_hasil,
                    ]);
                }
                $locked->stok_ditambahkan = true;
            }

            if (! $locked->bahan_dipotong) {
                foreach ($locked->materials as $mat) {
                    if (! $mat->bahan_baku_id) {
                        continue;
                    }
                    $bahan = BahanBaku::whereKey($mat->bahan_baku_id)->lockForUpdate()->first();
                    if (! $bahan) {
                        continue;
                    }
                    $newStock = max(0, (float) $bahan->stok - (float) $mat->qty_digunakan);
                    $bahan->update(['stok' => $newStock]);

                    if ($newStock <= (float) $bahan->stok_minimum) {
                        $lowStockWarnings[] = "{$bahan->nama_bahan} tersisa {$newStock} {$bahan->satuan} (min {$bahan->stok_minimum} {$bahan->satuan})";
                        AppNotification::notifyOwners(
                            'Stok Bahan Baku Menipis',
                            "Setelah produksi {$locked->kode_produksi}, stok {$bahan->nama_bahan} tersisa {$newStock} {$bahan->satuan} (minimum {$bahan->stok_minimum} {$bahan->satuan}).",
                            'warning',
                            'alert-triangle',
                            route('owner.bahanbaku.edit', $bahan)
                        );
                    }
                }
                $locked->bahan_dipotong = true;
            }

            $locked->status = 'selesai';
            $locked->waktu_selesai = now();
            $locked->save();
        });

        $this->refresh();

        return $lowStockWarnings;
    }
}

