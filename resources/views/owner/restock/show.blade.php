@extends('layouts.app')
@section('title','Detail Restock ' . $restock->kode_restock)
@section('page-title','Detail Restock')

@section('content')
<div class="page-header">
    <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <h1>{{ $restock->kode_restock }}</h1>
            <span class="badge {{ $restock->status_badge_class }}">{{ $restock->status_label }}</span>
            @if($restock->prioritas === 'mendesak') <span class="badge badge-red">Mendesak</span> @endif
        </div>
        <p>Dibuat {{ $restock->created_at->format('d M Y, H:i') }} oleh {{ $restock->creator->name ?? 'Sistem' }}</p>
    </div>
    <a href="{{ route('owner.restock.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="clipboard" :size="16" /> Informasi Pengantaran</h3></div>
        <div class="card-body">
            <table style="width:100%;font-size:.85rem">
                <tr><td style="padding:7px 0;color:var(--gray-500);width:40%">Driver Tujuan</td><td><strong>{{ $restock->driver->name ?? '–' }}</strong> ({{ $restock->driver->phone ?? '–' }})</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Rider Pengantar</td><td><strong>{{ $restock->rider->name ?? 'Belum ditugaskan' }}</strong></td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Lokasi Pengantaran</td><td>{{ $restock->lokasiMangkal->nama_lokasi ?? 'Belum ditentukan' }}</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Waktu Diambil</td><td>{{ $restock->waktu_diambil?->format('d M Y, H:i') ?? '–' }}</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Waktu Diantar</td><td>{{ $restock->waktu_diantar?->format('d M Y, H:i') ?? '–' }}</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Waktu Selesai</td><td>{{ $restock->waktu_selesai?->format('d M Y, H:i') ?? '–' }}</td></tr>
            </table>

            @if($restock->catatan_driver)
            <div class="alert alert-info" style="margin-top:12px;margin-bottom:0;font-size:.8rem"><x-icon name="file-text" :size="14" /> <div><strong>Catatan Driver/Owner:</strong> {{ $restock->catatan_driver }}</div></div>
            @endif
            @if($restock->catatan_rider)
            <div class="alert alert-success" style="margin-top:10px;margin-bottom:0;font-size:.8rem"><x-icon name="check-circle" :size="14" /> <div><strong>Catatan Rider:</strong> {{ $restock->catatan_rider }}</div></div>
            @endif

            @if(!in_array($restock->status, ['selesai', 'dibatalkan'], true))
            <hr style="border:none;border-top:1px solid var(--gray-100);margin:16px 0">
            <form method="POST" action="{{ route('owner.restock.assign', $restock) }}" style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
                @csrf @method('PATCH')
                <div style="flex:1;min-width:180px">
                    <label class="form-label">Tugaskan / Ganti Rider</label>
                    <select name="rider_id" class="form-control" required>
                        <option value="">-- Pilih Rider --</option>
                        @foreach($riders as $rd)
                        <option value="{{ $rd->id }}" {{ $restock->rider_id==$rd->id ? 'selected' : '' }}>{{ $rd->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><x-icon name="truck" :size="14" /> Tugaskan</button>
            </form>
            <form method="POST" action="{{ route('owner.restock.cancel', $restock) }}" style="margin-top:10px">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Batalkan permintaan restock ini?')"><x-icon name="x-circle" :size="14" /> Batalkan Restock</button>
            </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Item Restock ({{ $restock->items->count() }})</h3></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama Item</th><th>Jenis</th><th>Jumlah</th><th>Stok Gudang</th></tr></thead>
                <tbody>
                @foreach($restock->items as $item)
                <tr>
                    <td><strong>{{ $item->nama_item }}</strong></td>
                    <td><span class="badge {{ $item->item_type==='menu' ? 'badge-blue' : 'badge-gray' }}">{{ $item->item_type==='menu' ? 'Produk Menu' : 'Bahan Baku' }}</span></td>
                    <td style="font-weight:700">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }} {{ $item->satuan }}</td>
                    <td style="font-size:.78rem;color:var(--gray-500)">
                        @if($item->item_type==='bahan_baku' && $item->bahanBaku)
                            {{ rtrim(rtrim(number_format($item->bahanBaku->stok, 2, ',', '.'), '0'), ',') }} {{ $item->bahanBaku->satuan }}
                            @if($restock->stok_dipotong) <span class="badge badge-green">Terpotong</span> @endif
                        @elseif($item->item_type==='menu' && $item->menu)
                            {{ rtrim(rtrim(number_format($item->menu->stok_produksi, 2, ',', '.'), '0'), ',') }} cup
                            @if($restock->stok_dipotong) <span class="badge badge-green">Terpotong</span> @endif
                        @else – @endif
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

