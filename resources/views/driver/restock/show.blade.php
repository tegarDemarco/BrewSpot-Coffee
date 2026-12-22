@extends('layouts.app')
@section('title','Detail Restock ' . $restock->kode_restock)
@section('page-title','Detail Request Restock')

@section('content')
<div class="page-header">
    <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <h1>{{ $restock->kode_restock }}</h1>
            <span class="badge {{ $restock->status_badge_class }}">{{ $restock->status_label }}</span>
            @if($restock->prioritas === 'mendesak') <span class="badge badge-red">Mendesak</span> @endif
        </div>
        <p>Diajukan {{ $restock->created_at->format('d M Y, H:i') }}</p>
    </div>
    <a href="{{ route('driver.restock.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="truck" :size="16" /> Status Pengantaran</h3></div>
        <div class="card-body">
            <table style="width:100%;font-size:.85rem">
                <tr><td style="padding:7px 0;color:var(--gray-500);width:40%">Lokasi Pengantaran</td><td><strong>{{ $restock->lokasiMangkal->nama_lokasi ?? 'Belum ditentukan' }}</strong></td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Rider Pengantar</td><td><strong>{{ $restock->rider->name ?? 'Menunggu rider' }}</strong></td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">HP Rider</td><td>{{ $restock->rider->phone ?? '–' }}</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Waktu Diambil</td><td>{{ $restock->waktu_diambil?->format('d M Y, H:i') ?? '–' }}</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Waktu Diantar</td><td>{{ $restock->waktu_diantar?->format('d M Y, H:i') ?? '–' }}</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Waktu Selesai</td><td>{{ $restock->waktu_selesai?->format('d M Y, H:i') ?? '–' }}</td></tr>
            </table>

            @if($restock->catatan_driver)
            <div class="alert alert-info" style="margin-top:12px;margin-bottom:0;font-size:.8rem"><x-icon name="file-text" :size="14" /> <div><strong>Catatan Anda:</strong> {{ $restock->catatan_driver }}</div></div>
            @endif
            @if($restock->catatan_rider)
            <div class="alert alert-success" style="margin-top:10px;margin-bottom:0;font-size:.8rem"><x-icon name="check-circle" :size="14" /> <div><strong>Catatan Rider:</strong> {{ $restock->catatan_rider }}</div></div>
            @endif

            @if(in_array($restock->status, ['diambil', 'diantar'], true))
            <form method="POST" action="{{ route('driver.restock.terima', $restock) }}" style="margin-top:16px">
                @csrf
                <button type="submit" class="btn btn-success" style="width:100%;justify-content:center;padding:12px" onclick="return confirm('Konfirmasi semua stok restock sudah Anda terima?')">
                    <x-icon name="check-circle" :size="16" /> Konfirmasi Stok Diterima
                </button>
            </form>
            @elseif($restock->status === 'menunggu')
            <form method="POST" action="{{ route('driver.restock.batal', $restock) }}" style="margin-top:16px">
                @csrf
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Batalkan permintaan restock ini?')"><x-icon name="x-circle" :size="14" /> Batalkan Permintaan</button>
            </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Daftar Item ({{ $restock->items->count() }})</h3></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama Item</th><th>Jenis</th><th>Jumlah</th></tr></thead>
                <tbody>
                @foreach($restock->items as $item)
                <tr>
                    <td><strong>{{ $item->nama_item }}</strong></td>
                    <td><span class="badge {{ $item->item_type==='menu' ? 'badge-blue' : 'badge-gray' }}">{{ $item->item_type==='menu' ? 'Produk Menu' : 'Bahan Baku' }}</span></td>
                    <td style="font-weight:700">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }} {{ $item->satuan }}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

