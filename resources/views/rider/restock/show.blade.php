@extends('layouts.app')
@section('title','Detail Restock ' . $restock->kode_restock)
@section('page-title','Detail Restock')
@section('page-sub', $restock->kode_restock . ' • ' . ($restock->driver->name ?? 'Driver'))

@include('components.osm-helpers')
@push('styles')
<style>
#riderDetailMap {
    height: 360px;
    width: 100%;
    isolation: isolate;
    z-index: 1;
    background: #e2e8f0;
}
</style>
@endpush

@section('content')
@php
    $isMine = $restock->rider_id === auth()->id();
    $loc = $restock->lokasiMangkal;
    $hasLocCoords = $loc && \App\Models\LokasiMangkal::isWithinWonosobo($loc->latitude, $loc->longitude);
    $hasDriverGps = \App\Models\LokasiMangkal::isWithinWonosobo($restock->driver_latitude, $restock->driver_longitude);
    $hasCoords = $hasDriverGps || $hasLocCoords;
    $navLat = $hasDriverGps ? $restock->driver_latitude : ($hasLocCoords ? $loc->latitude : null);
    $navLng = $hasDriverGps ? $restock->driver_longitude : ($hasLocCoords ? $loc->longitude : null);
@endphp

<div class="page-header">
    <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <h1>{{ $restock->kode_restock }}</h1>
            <span class="badge {{ $restock->status_badge_class }}">{{ $restock->status_label }}</span>
            @if($restock->prioritas === 'mendesak')
                <span class="badge badge-red">Mendesak</span>
            @endif
        </div>
        <p>Diajukan {{ $restock->created_at->format('d M Y, H:i') }} • oleh {{ $restock->creator->name ?? 'Sistem' }}</p>
    </div>
    <a href="{{ route('rider.restock.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<div class="grid-col-7-5">
    <!-- LEFT: MAP & TIMELINE -->
    <div style="display:flex;flex-direction:column;gap:18px">
        <div class="card bs-map-card" id="riderDetailMapCard">
            <div class="card-header">
                <h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map-pin" :size="16" /> Lokasi Antar: {{ $loc->nama_lokasi ?? 'Belum ditentukan' }}</h3>
                @if($hasCoords)
                <a href="https://www.openstreetmap.org/?mlat={{ $navLat }}&mlon={{ $navLng }}#map=17/{{ $navLat }}/{{ $navLng }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline">Buka OSM ↗</a>
                @endif
            </div>
            <div id="riderDetailMap" class="bs-map-canvas"></div>
            <div style="padding:10px 16px;background:var(--gray-50);border-top:1px solid var(--gray-100);font-size:.75rem;color:var(--gray-500);display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px">
                <span>{{ $loc->alamat ?? 'Koordinat lokasi belum ditetapkan pada titik mangkal ini.' }}</span>
                <span id="riderDetMapStatus"></span>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Daftar Produk / Bahan Baku Diantar</h3></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>Nama Item</th><th>Jenis</th><th>Jumlah</th><th>Stok Gudang</th></tr></thead>
                    <tbody>
                    @foreach($restock->items as $i => $item)
                    <tr>
                        <td style="color:var(--gray-400)">{{ $i + 1 }}</td>
                        <td><strong>{{ $item->nama_item }}</strong></td>
                        <td>
                            <span class="badge {{ $item->item_type === 'menu' ? 'badge-blue' : 'badge-gray' }}">
                                {{ $item->item_type === 'menu' ? 'Produk Menu' : 'Bahan Baku' }}
                            </span>
                        </td>
                        <td style="font-weight:700;color:var(--navy)">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }} {{ $item->satuan }}</td>
                        <td style="font-size:.78rem;color:var(--gray-500)">
                            @if($item->item_type === 'bahan_baku' && $item->bahanBaku)
                                {{ rtrim(rtrim(number_format($item->bahanBaku->stok, 2, ',', '.'), '0'), ',') }} {{ $item->bahanBaku->satuan }}
                                @if($restock->stok_dipotong)
                                    <span class="badge badge-green" style="margin-left:4px">Terpotong</span>
                                @endif
                            @elseif($item->item_type === 'menu' && $item->menu)
                                {{ rtrim(rtrim(number_format($item->menu->stok_produksi, 2, ',', '.'), '0'), ',') }} cup
                                @if($restock->stok_dipotong)
                                    <span class="badge badge-green" style="margin-left:4px">Terpotong</span>
                                @endif
                            @else
                                –
                            @endif
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- RIGHT: DRIVER INFO, ACTIONS, STATUS -->
    <div style="display:flex;flex-direction:column;gap:18px">
        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="user" :size="16" /> Informasi Driver</h3></div>
            <div class="card-body">
                <table style="width:100%;font-size:.84rem">
                    <tr><td style="padding:6px 0;color:var(--gray-500);width:38%">Nama Driver</td><td><strong>{{ $restock->driver->name ?? '–' }}</strong></td></tr>
                    <tr><td style="padding:6px 0;color:var(--gray-500)">No. HP</td><td>{{ $restock->driver->phone ?? '–' }}</td></tr>
                    <tr><td style="padding:6px 0;color:var(--gray-500)">Rider Pengantar</td><td><strong>{{ $restock->rider->name ?? 'Belum diambil' }}</strong></td></tr>
                    <tr><td style="padding:6px 0;color:var(--gray-500)">Waktu Diambil</td><td>{{ $restock->waktu_diambil?->format('d M Y, H:i') ?? '–' }}</td></tr>
                    <tr><td style="padding:6px 0;color:var(--gray-500)">Waktu Diantar</td><td>{{ $restock->waktu_diantar?->format('d M Y, H:i') ?? '–' }}</td></tr>
                    <tr><td style="padding:6px 0;color:var(--gray-500)">Waktu Selesai</td><td>{{ $restock->waktu_selesai?->format('d M Y, H:i') ?? '–' }}</td></tr>
                </table>

                @if($restock->catatan_driver)
                <div class="alert alert-info" style="margin-top:14px;margin-bottom:0;font-size:.78rem">
                    <x-icon name="file-text" :size="14" />
                    <div><strong>Catatan Driver:</strong><br>{{ $restock->catatan_driver }}</div>
                </div>
                @endif

                @if($restock->catatan_rider)
                <div class="alert alert-success" style="margin-top:10px;margin-bottom:0;font-size:.78rem">
                    <x-icon name="check-circle" :size="14" />
                    <div><strong>Catatan Rider:</strong><br>{{ $restock->catatan_rider }}</div>
                </div>
                @endif
            </div>
        </div>

        <!-- ACTION PANEL -->
        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="truck" :size="16" /> Aksi Pengantaran</h3></div>
            <div class="card-body">
                @if($restock->status === 'menunggu')
                    <p style="font-size:.82rem;color:var(--gray-500);margin-bottom:14px">
                        Ambil tugas ini untuk mulai menyiapkan stok baru di basecamp dan mengantarkannya ke driver di lapangan.
                    </p>
                    <form method="POST" action="{{ route('rider.restock.ambil', $restock) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px">
                            <x-icon name="truck" :size="16" /> Ambil Tugas Restock
                        </button>
                    </form>
                @elseif($isMine && $restock->status === 'diambil')
                    <p style="font-size:.82rem;color:var(--gray-500);margin-bottom:14px">
                        Stok sedang Anda siapkan. Klik <strong>Mulai Antar</strong> saat Anda sudah berangkat menuju lokasi driver.
                    </p>
                    <form method="POST" action="{{ route('rider.restock.antar', $restock) }}" style="margin-bottom:10px">
                        @csrf
                        <button type="submit" class="btn btn-blue" style="width:100%;justify-content:center;padding:12px">
                            <x-icon name="play" :size="15" /> Mulai Antar ke Driver
                        </button>
                    </form>
                    <form method="POST" action="{{ route('rider.restock.selesai', $restock) }}">
                        @csrf
                        <div class="form-group" style="margin-top:14px;margin-bottom:10px">
                            <label class="form-label">Catatan Serah Terima (opsional)</label>
                            <textarea name="catatan_rider" class="form-control" style="min-height:68px" placeholder="cth: Stok diterima langsung oleh driver dalam kondisi baik"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%;justify-content:center" onclick="return confirm('Konfirmasi stok sudah diserahkan ke driver?')">
                            <x-icon name="check-circle" :size="15" /> Langsung Tandai Selesai
                        </button>
                    </form>
                    <form method="POST" action="{{ route('rider.restock.batal', $restock) }}" style="margin-top:10px">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm" style="width:100%;justify-content:center;color:var(--danger);border-color:#fecaca" onclick="return confirm('Kembalikan tugas ke antrian menunggu?')">
                            Kembalikan ke Antrian
                        </button>
                    </form>
                @elseif($isMine && $restock->status === 'diantar')
                    <p style="font-size:.82rem;color:var(--gray-500);margin-bottom:12px">
                        Anda sedang dalam perjalanan. Setelah stok diserahkan ke driver, selesaikan pengantaran di bawah ini.
                    </p>
                    <form method="POST" action="{{ route('rider.restock.selesai', $restock) }}">
                        @csrf
                        <div class="form-group" style="margin-bottom:12px">
                            <label class="form-label">Catatan Serah Terima (opsional)</label>
                            <textarea name="catatan_rider" class="form-control" style="min-height:70px" placeholder="cth: Diterima lengkap di lokasi mangkal"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%;justify-content:center;padding:12px">
                            <x-icon name="check-circle" :size="16" /> Selesaikan Pengantaran
                        </button>
                    </form>
                    <div class="form-hint" style="margin-top:8px">Stok gudang bahan baku otomatis dikurangi saat pengantaran selesai.</div>
                @elseif($restock->status === 'selesai')
                    <div class="alert alert-success" style="margin:0">
                        <x-icon name="check-circle" :size="16" />
                        <span>Pengantaran selesai pada {{ $restock->waktu_selesai?->format('d M Y, H:i') }}.</span>
                    </div>
                @else
                    <div class="alert alert-danger" style="margin:0">
                        <x-icon name="x-circle" :size="16" />
                        <span>Permintaan restock ini telah dibatalkan.</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wonosoboCenter = [-7.3614, 109.9017];
    const hasLocCoords = @json($hasLocCoords);
    const locLat = @json($hasLocCoords ? (float) $loc->latitude : null);
    const locLng = @json($hasLocCoords ? (float) $loc->longitude : null);
    const hasDriverGps = @json($hasDriverGps);
    const gpsLat = @json($hasDriverGps ? (float) $restock->driver_latitude : null);
    const gpsLng = @json($hasDriverGps ? (float) $restock->driver_longitude : null);
    const title = @json($loc->nama_lokasi ?? 'Lokasi Pengantaran');
    const alamat = @json($loc->alamat ?? '');

    const initialCenter = hasDriverGps
        ? [gpsLat, gpsLng]
        : (hasLocCoords ? [locLat, locLng] : wonosoboCenter);

    const map = L.map('riderDetailMap', {
        center: initialCenter,
        zoom: (hasDriverGps || hasLocCoords) ? 15 : 13,
    });

    const bounds = [];
    if (hasLocCoords) bounds.push([locLat, locLng]);
    if (hasDriverGps) bounds.push([gpsLat, gpsLng]);

    const statusEl = document.getElementById('riderDetMapStatus');
    window.BrewSpotOSM.attachControls({
        map,
        cardEl: document.getElementById('riderDetailMapCard'),
        onCenter: () => {
            if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
            else if (bounds.length === 1) map.setView(bounds[0], 16);
            else map.setView(wonosoboCenter, 13);
        },
        onStatus: function (msg, type) {
            if (!statusEl) return;
            statusEl.textContent = msg;
            statusEl.style.color = type === 'error' ? 'var(--danger)' : (type === 'done' ? 'var(--success)' : 'var(--blue)');
        },
    });

    if (hasLocCoords) {
        const marker = L.marker([locLat, locLng], {
            icon: window.BrewSpotOSM.makeRoutePinIcon('R', @json($restock->status === 'selesai' ? 'selesai' : 'aktif')),
            title,
        }).addTo(map);
        marker.bindPopup(`
            <div>
                <strong style="font-size:13px;color:#0a0a0a;text-transform:uppercase">${window.BrewSpotOSM.escapeHtml(title)}</strong>
                <div style="font-size:11.5px;color:#52524c;margin-top:4px">${window.BrewSpotOSM.escapeHtml(alamat)}</div>
            </div>
        `, { className: 'bs-osm-popup' });
        if (!hasDriverGps) marker.openPopup();
    }

    if (hasDriverGps) {
        const gpsIcon = L.divIcon({
            className: '',
            html: '<div class="bs-device-dot"></div>',
            iconSize: [16, 16],
            iconAnchor: [8, 8],
        });
        const gpsMarker = L.marker([gpsLat, gpsLng], { icon: gpsIcon, zIndexOffset: 950 }).addTo(map);
        gpsMarker.bindPopup(`
            <div>
                <strong style="font-size:13px;color:#0a0a0a;text-transform:uppercase">Posisi Real-Time Driver</strong>
                <div style="font-size:11px;color:#52524c;margin-top:3px"><code>${gpsLat.toFixed(6)}, ${gpsLng.toFixed(6)}</code></div>
            </div>
        `, { className: 'bs-osm-popup' }).openPopup();
    }

    if (hasLocCoords && hasDriverGps) {
        const distSq = Math.pow(locLat - gpsLat, 2) + Math.pow(locLng - gpsLng, 2);
        if (distSq > 0.00000004) {
            L.polyline([[locLat, locLng], [gpsLat, gpsLng]], {
                color: '#ff3b1d',
                weight: 3,
                opacity: 0.85,
                dashArray: '6, 6',
            }).addTo(map);
        }
        map.fitBounds(bounds, { padding: [55, 55], maxZoom: 17 });
    } else if (hasDriverGps || hasLocCoords) {
        map.setView(initialCenter, 16);
    }
})();
</script>
@endpush

