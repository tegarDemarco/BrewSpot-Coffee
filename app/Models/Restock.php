<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Restock extends Model
{
    use HasFactory;

    protected $table = 'restocks';

    protected $fillable = [
        'kode_restock',
        'driver_id',
        'rider_id',
        'kunjungan_id',
        'lokasi_mangkal_id',
        'driver_latitude',
        'driver_longitude',
        'created_by',
        'status',
        'prioritas',
        'stok_dipotong',
        'catatan_driver',
        'catatan_rider',
        'waktu_diambil',
        'waktu_diantar',
        'waktu_selesai',
    ];

    protected $casts = [
        'driver_latitude' => 'float',
        'driver_longitude' => 'float',
        'stok_dipotong' => 'boolean',
        'waktu_diambil' => 'datetime',
        'waktu_diantar' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $restock) {
            if (! $restock->kode_restock) {
                $restock->kode_restock = 'RST-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            }
        });
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function rider()
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function kunjungan()
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }

    public function lokasiMangkal()
    {
        return $this->belongsTo(LokasiMangkal::class, 'lokasi_mangkal_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(RestockItem::class, 'restock_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu Rider',
            'diambil' => 'Stok Diambil',
            'diantar' => 'Sedang Diantar',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'menunggu' => 'badge-orange',
            'diambil' => 'badge-navy',
            'diantar' => 'badge-blue',
            'selesai' => 'badge-green',
            'dibatalkan' => 'badge-red',
            default => 'badge-gray',
        };
    }

    public function getDurasiAntarAttribute(): ?string
    {
        $start = $this->waktu_diambil ?? $this->created_at;
        if (! $this->waktu_selesai || ! $start) {
            return null;
        }
        $minutes = (int) round($start->diffInMinutes($this->waktu_selesai));
        if ($minutes < 60) {
            return "{$minutes} mnt";
        }
        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        return "{$hours}j {$rem}m";
    }

    /**
     * Complete the restock delivery and deduct warehouse bahan baku stock atomically (idempotent).
     *
     * @return array<int, string> Warning messages for items that fell below minimum stock.
     */
    public function markCompleted(?string $catatanRider = null): array
    {
        $lowStockWarnings = [];

        DB::transaction(function () use ($catatanRider, &$lowStockWarnings) {
            $locked = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'selesai') {
                return;
            }

            $locked->load('items');

            if (! $locked->stok_dipotong) {
                foreach ($locked->items as $item) {
                    if ($item->item_type === 'bahan_baku' && $item->bahan_baku_id) {
                        $bahan = BahanBaku::whereKey($item->bahan_baku_id)->lockForUpdate()->first();
                        if (! $bahan) {
                            continue;
                        }
                        $newStock = max(0, (float) $bahan->stok - (float) $item->qty);
                        $bahan->update(['stok' => $newStock]);

                        if ($newStock <= (float) $bahan->stok_minimum) {
                            $lowStockWarnings[] = "{$bahan->nama_bahan} tersisa {$newStock} {$bahan->satuan} (min {$bahan->stok_minimum} {$bahan->satuan})";
                            AppNotification::notifyOwners(
                                'Stok Bahan Baku Menipis',
                                "Setelah restock {$locked->kode_restock}, stok {$bahan->nama_bahan} tersisa {$newStock} {$bahan->satuan} (minimum {$bahan->stok_minimum} {$bahan->satuan}).",
                                'warning',
                                'alert-triangle',
                                route('owner.bahanbaku.edit', $bahan)
                            );
                        }
                    } elseif ($item->item_type === 'menu' && $item->menu_id) {
                        $menu = Menu::whereKey($item->menu_id)->lockForUpdate()->first();
                        if (! $menu) {
                            continue;
                        }
                        $newProdStock = max(0, (float) $menu->stok_produksi - (float) $item->qty);
                        $menu->update(['stok_produksi' => $newProdStock]);

                        if ($newProdStock <= (float) $menu->stok_minimum) {
                            $lowStockWarnings[] = "Produk {$menu->nama_menu} tersisa {$newProdStock} cup (min {$menu->stok_minimum} cup)";
                            AppNotification::notifyBaristas(
                                'Stok Produk Menipis - Perlu Produksi',
                                "Setelah restock {$locked->kode_restock}, stok siap antar {$menu->nama_menu} tersisa {$newProdStock} cup (minimum {$menu->stok_minimum} cup).",
                                'warning',
                                'coffee',
                                route('barista.produksi.create', ['menu_id' => $menu->id])
                            );
                            AppNotification::notifyOwners(
                                'Stok Produk Produksi Menipis',
                                "Stok siap antar {$menu->nama_menu} tersisa {$newProdStock} cup. Segera jadwalkan produksi Barista.",
                                'warning',
                                'coffee',
                                route('owner.produksi.index')
                            );
                        }
                    }
                }
                $locked->stok_dipotong = true;
            }

            $locked->status = 'selesai';
            $locked->waktu_selesai = now();
            if ($locked->waktu_diambil === null) {
                $locked->waktu_diambil = now();
            }
            if ($locked->waktu_diantar === null) {
                $locked->waktu_diantar = now();
            }
            if ($catatanRider !== null && trim($catatanRider) !== '') {
                $locked->catatan_rider = trim($catatanRider);
            }
            $locked->save();
        });

        $this->refresh();

        return $lowStockWarnings;
    }
}

