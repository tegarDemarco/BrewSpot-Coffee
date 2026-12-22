@extends('layouts.app')
@section('title','Detail Produksi ' . $produksi->kode_produksi)
@section('page-title','Detail Produksi')

@section('content')
<div class="page-header">
    <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <h1>{{ $produksi->kode_produksi }}</h1>
            <span class="badge {{ $produksi->status_badge_class }}">{{ $produksi->status_label }}</span>
        </div>
        <p>Dibuat {{ $produksi->waktu_produksi->format('d M Y, H:i') }} • oleh {{ $produksi->barista->name ?? 'Barista' }}</p>
    </div>
    <a href="{{ route('barista.produksi.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="coffee" :size="16" /> Informasi Batch Produksi</h3></div>
        <div class="card-body">
            <table style="width:100%;font-size:.85rem">
                <tr><td style="padding:7px 0;color:var(--gray-500);width:42%">Produk</td><td><strong>{{ $produksi->menu->nama_menu ?? '–' }}</strong></td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Jumlah Hasil</td><td><strong style="color:var(--blue)">{{ rtrim(rtrim(number_format($produksi->qty_hasil, 2, ',', '.'), '0'), ',') }} {{ $produksi->satuan }}</strong></td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Stok Produk Saat Ini</td><td><strong>{{ rtrim(rtrim(number_format($produksi->menu->stok_produksi ?? 0, 2, ',', '.'), '0'), ',') }} {{ $produksi->satuan }}</strong></td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Barista</td><td>{{ $produksi->barista->name ?? '–' }}</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Waktu Mulai</td><td>{{ $produksi->waktu_produksi->format('d M Y, H:i') }}</td></tr>
                <tr><td style="padding:7px 0;color:var(--gray-500)">Waktu Selesai</td><td>{{ $produksi->waktu_selesai?->format('d M Y, H:i') ?? '–' }}</td></tr>
            </table>

            @if($produksi->catatan)
            <div class="alert alert-info" style="margin-top:12px;margin-bottom:0;font-size:.8rem">
                <x-icon name="file-text" :size="14" /> <div><strong>Catatan:</strong> {{ $produksi->catatan }}</div>
            </div>
            @endif

            @if($produksi->status === 'diproses' && $produksi->barista_id === auth()->id())
            <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap">
                <form method="POST" action="{{ route('barista.produksi.selesai', $produksi) }}" style="flex:1">
                    @csrf
                    <button type="submit" class="btn btn-success" style="width:100%;justify-content:center">
                        <x-icon name="check-circle" :size="15" /> Selesaikan &amp; Tambah ke Stok
                    </button>
                </form>
                <form method="POST" action="{{ route('barista.produksi.batal', $produksi) }}">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Batalkan batch produksi ini?')">Batalkan</button>
                </form>
            </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Bahan Baku Digunakan</h3></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Bahan Baku</th><th>Qty Digunakan</th><th>Stok Gudang</th></tr></thead>
                <tbody>
                @forelse($produksi->materials as $mt)
                <tr>
                    <td><strong>{{ $mt->nama_bahan }}</strong></td>
                    <td style="font-weight:700">{{ rtrim(rtrim(number_format($mt->qty_digunakan, 2, ',', '.'), '0'), ',') }} {{ $mt->satuan }}</td>
                    <td style="font-size:.78rem;color:var(--gray-500)">
                        @if($mt->bahanBaku)
                            {{ rtrim(rtrim(number_format($mt->bahanBaku->stok, 2, ',', '.'), '0'), ',') }} {{ $mt->bahanBaku->satuan }}
                            @if($produksi->bahan_dipotong) <span class="badge badge-green">Terpotong</span> @endif
                        @else – @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="3"><div class="empty-state" style="padding:24px 0"><p>Tidak ada pencatatan bahan baku terpisah</p></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

