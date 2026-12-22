@extends('layouts.app')
@section('title','Tugaskan Restock')
@section('page-title','Tugaskan Restock')
@section('page-sub','Buat perintah pengantaran stok baru ke driver di lapangan')

@section('content')
<div class="page-header">
    <div><h1>Tugaskan Restock Baru</h1><p>Pilih driver tujuan, rider pengantar (opsional), dan daftar produk / bahan baku</p></div>
    <a href="{{ route('owner.restock.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<form method="POST" action="{{ route('owner.restock.store') }}">
    @csrf
    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="clipboard" :size="16" /> Informasi Pengantaran</h3></div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Driver Tujuan *</label>
                    <select name="driver_id" id="driverSelect" class="form-control" required>
                        <option value="">-- Pilih Driver --</option>
                        @foreach($drivers as $d)
                        <option value="{{ $d->id }}" data-lokasi="{{ $d->kunjunganAktif?->lokasi_mangkal_id }}" {{ old('driver_id')==$d->id ? 'selected' : '' }}>
                            {{ $d->name }}@if($d->kunjunganAktif?->lokasiMangkal) (Mangkal: {{ $d->kunjunganAktif->lokasiMangkal->nama_lokasi }})@endif
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tugaskan Rider <small style="color:var(--gray-400)">(opsional — kosongkan agar masuk antrian)</small></label>
                    <select name="rider_id" class="form-control">
                        <option value="">-- Masuk Antrian Semua Rider --</option>
                        @foreach($riders as $rd)
                        <option value="{{ $rd->id }}" {{ old('rider_id')==$rd->id ? 'selected' : '' }}>{{ $rd->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Titik Lokasi Pengantaran</label>
                    <select name="lokasi_mangkal_id" id="lokasiSelect" class="form-control">
                        <option value="">-- Otomatis dari kunjungan aktif driver --</option>
                        @foreach($lokasi as $lok)
                        <option value="{{ $lok->id }}" {{ old('lokasi_mangkal_id')==$lok->id ? 'selected' : '' }}>{{ $lok->nama_lokasi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Prioritas *</label>
                    <select name="prioritas" class="form-control" required>
                        <option value="normal" {{ old('prioritas')==='normal' ? 'selected' : '' }}>Normal</option>
                        <option value="mendesak" {{ old('prioritas')==='mendesak' ? 'selected' : '' }}>Mendesak</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan Tambahan</label>
                    <textarea name="catatan_driver" class="form-control" placeholder="Instruksi untuk rider / driver...">{{ old('catatan_driver') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Daftar Produk &amp; Bahan Baku</h3></div>
            <div class="card-body">
                <div class="alert alert-info" style="font-size:.78rem;margin-bottom:14px">
                    <x-icon name="lightbulb" :size="15" />
                    <span>Pilih <strong>Bahan Baku</strong> (otomatis memotong stok gudang saat pengantaran selesai) atau <strong>Produk Menu</strong>.</span>
                </div>
                <div id="restock-items-container"></div>
                <button type="button" onclick="addRestockItem()" class="btn btn-outline" style="width:100%;border-style:dashed;justify-content:center;margin-top:4px">
                    <x-icon name="plus" :size="14" /> Tambah Item Stok
                </button>
            </div>
        </div>
    </div>

    <div style="margin-top:16px;display:flex;justify-content:flex-end;gap:10px">
        <a href="{{ route('owner.restock.index') }}" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="save" :size="15" /> Simpan &amp; Kirim Tugas Restock</button>
    </div>
</form>
@endsection

@push('scripts')
@php
    $restockMenusJson = $menus->map(fn($m) => ['id' => $m->id, 'nama' => $m->nama_menu, 'satuan' => 'cup', 'stok' => $m->stok_produksi])->values();
    $restockBahanJson = $bahanBaku->map(fn($b) => ['id' => $b->id, 'nama' => $b->nama_bahan, 'satuan' => $b->satuan, 'stok' => $b->stok])->values();
@endphp
<script>
const restockMenus = @json($restockMenusJson);
const restockBahan = @json($restockBahanJson);
let itemIdx = 0;

document.getElementById('driverSelect').addEventListener('change', function () {
    const lok = this.options[this.selectedIndex]?.dataset?.lokasi;
    if (lok) {
        document.getElementById('lokasiSelect').value = lok;
    }
});

function buildOptions(type) {
    if (type === 'menu') {
        return restockMenus.map(m => `<option value="${m.id}" data-satuan="${m.satuan}">${m.nama} (stok produksi: ${m.stok} cup)</option>`).join('');
    }
    return restockBahan.map(b => `<option value="${b.id}" data-satuan="${b.satuan}">${b.nama} (sisa ${b.stok} ${b.satuan})</option>`).join('');
}

function addRestockItem() {
    itemIdx++;
    const idx = itemIdx;
    document.getElementById('restock-items-container').insertAdjacentHTML('beforeend', `
        <div class="rs-item-row" style="border:2px solid var(--ink);padding:12px;margin-bottom:10px;background:#fff">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <strong style="font-family:'IBM Plex Mono',monospace;font-size:.78rem;color:var(--ink);text-transform:uppercase">Item #${idx}</strong>
                <button type="button" onclick="this.closest('.rs-item-row').remove()" style="background:var(--red);border:1.5px solid var(--ink);padding:2px 8px;color:#fff;font-size:.72rem;font-weight:700">Hapus</button>
            </div>
            <div style="display:grid;grid-template-columns:130px 1fr;gap:8px;margin-bottom:8px">
                <select name="items[${idx}][item_type]" class="form-control rs-type" required>
                    <option value="bahan_baku">Bahan Baku</option>
                    <option value="menu">Produk Menu</option>
                </select>
                <select name="items[${idx}][item_id]" class="form-control rs-item-id" required>
                    <option value="">-- Pilih Item --</option>${buildOptions('bahan_baku')}
                </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--gray-500);display:block;margin-bottom:3px">Jumlah</label>
                    <input type="number" step="0.1" min="0.1" name="items[${idx}][qty]" class="form-control" value="1" required>
                </div>
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--gray-500);display:block;margin-bottom:3px">Satuan</label>
                    <input type="text" name="items[${idx}][satuan]" class="form-control rs-satuan" placeholder="otomatis">
                </div>
            </div>
        </div>
    `);

    const row = document.querySelector('#restock-items-container .rs-item-row:last-child');
    const typeSel = row.querySelector('.rs-type');
    const itemSel = row.querySelector('.rs-item-id');
    const satInput = row.querySelector('.rs-satuan');

    typeSel.addEventListener('change', function () {
        itemSel.innerHTML = `<option value="">-- Pilih Item --</option>${buildOptions(this.value)}`;
        satInput.value = '';
    });
    itemSel.addEventListener('change', function () {
        const sat = this.options[this.selectedIndex]?.dataset?.satuan || '';
        if (sat) satInput.value = sat;
    });
}
addRestockItem();
</script>
@endpush

