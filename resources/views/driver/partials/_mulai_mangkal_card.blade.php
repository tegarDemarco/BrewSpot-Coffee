<div class="card" style="margin-bottom:20px">
    <div class="card-header" style="background:var(--yellow)">
        <h3 style="display:inline-flex;align-items:center;gap:7px">
            <x-icon name="map-pin" :size="16" /> Aktifkan Mangkal Sekarang
        </h3>
        @if($ruteHariIni)
            <a href="{{ route('driver.rute.show', $ruteHariIni) }}" class="btn btn-xs btn-outline">Detail Rute Hari Ini →</a>
        @else
            <a href="{{ route('driver.rute.index') }}" class="btn btn-xs btn-outline">Lihat Semua Rute →</a>
        @endif
    </div>
    <div class="card-body">
        @if($ruteHariIni && $ruteHariIni->details->isNotEmpty())
        <div style="margin-bottom:16px">
            <div style="font-family:'IBM Plex Mono',monospace;font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--gray-500);margin-bottom:8px">
                Mulai Cepat dari Rute Hari Ini ({{ $ruteHariIni->nama_rute }})
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                @foreach($ruteHariIni->details as $d)
                @php $kj = $d->kunjungan->first(); @endphp
                @if(!$kj && $d->lokasiMangkal)
                <form method="POST" action="{{ route('driver.kunjungan.mulai') }}" style="display:inline">
                    @csrf
                    <input type="hidden" name="lokasi_mangkal_id" value="{{ $d->lokasi_mangkal_id }}">
                    <input type="hidden" name="rute_id" value="{{ $ruteHariIni->id }}">
                    <input type="hidden" name="rute_detail_id" value="{{ $d->id }}">
                    <button type="submit" class="btn btn-sm btn-success">
                        <x-icon name="play" :size="13" /> {{ $d->urutan }}. {{ $d->lokasiMangkal->nama_lokasi }}
                    </button>
                </form>
                @endif
                @endforeach
            </div>
        </div>
        @endif

        @if($lokasiAktif->isNotEmpty())
        <form method="POST" action="{{ route('driver.kunjungan.mulai') }}" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
            @csrf
            <div style="flex:1;min-width:220px">
                <label class="form-label">Pilih Titik Mangkal Aktif</label>
                <select name="lokasi_mangkal_id" class="form-control" required>
                    <option value="">-- Pilih Lokasi Mangkal --</option>
                    @foreach($lokasiAktif as $lok)
                    <option value="{{ $lok->id }}">{{ $lok->nama_lokasi }} — {{ Str::limit($lok->alamat, 45) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <x-icon name="play" :size="14" /> Aktifkan Mangkal
            </button>
        </form>
        @else
        <div class="alert alert-warning" style="margin:0">
            <x-icon name="alert-triangle" :size="16" />
            <span>Belum ada titik mangkal aktif yang tersedia. Hubungi pemilik usaha untuk mengaktifkan lokasi mangkal.</span>
        </div>
        @endif
    </div>
</div>

