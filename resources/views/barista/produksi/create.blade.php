@extends('layouts.app')
@section('title','Catat Produksi Baru')
@section('page-title','Catat Produksi Baru')
@section('page-sub','Produksi stok baru produk untuk dijual Driver dan direstock Rider')

@section('content')
<div class="page-header">
    <div><h1>Catat Produksi Produk</h1><p>Pilih menu produk, jumlah hasil produksi, dan bahan baku yang digunakan</p></div>
    <a href="{{ route('barista.produksi.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<form method="POST" action="{{ route('barista.produksi.store') }}">
    @csrf
    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="coffee" :size="16" /> Informasi Produksi</h3></div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Produk / Menu *</label>
                    <select name="menu_id" class="form-control" required>
                        <option value="">-- Pilih Produk --</option>
                        @foreach($menus as $m)
                        <option value="{{ $m->id }}" {{ (string)old('menu_id', $selectedMenuId)===(string)$m->id ? 'selected' : '' }}>
                            {{ $m->nama_menu }} (Stok siap: {{ rtrim(rtrim(number_format($m->stok_produksi, 2, ',', '.'), '0'), ',') }} cup)
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jumlah Hasil Produksi *</label>
                        <input type="number" name="qty_hasil" step="1" min="1" class="form-control" value="{{ old('qty_hasil', 20) }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Satuan</label>
                        <select name="satuan" class="form-control">
                            @foreach(['cup','botol','liter','pcs'] as $sat)
                            <option value="{{ $sat }}" {{ old('satuan', 'cup')===$sat ? 'selected' : '' }}>{{ $sat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Status Produksi *</label>
                    <select name="status" class="form-control" required>
                        <option value="selesai" {{ old('status','selesai')==='selesai' ? 'selected' : '' }}>Langsung Selesai (Otomatis tambah stok produk &amp; potong bahan)</option>
                        <option value="diproses" {{ old('status')==='diproses' ? 'selected' : '' }}>Sedang Diproduksi (Selesaikan nanti setelah selesai racik)</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0">
                    <label class="form-label">Catatan Produksi</label>
                    <textarea name="catatan" class="form-control" placeholder="cth: Batch pagi hari untuk stok Alun-Alun &amp; Kampus...">{{ old('catatan') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Bahan Baku Terpakai (Opsional)</h3></div>
            <div class="card-body">
                <div class="alert alert-info" style="font-size:.78rem;margin-bottom:14px">
                    <x-icon name="lightbulb" :size="15" />
                    <span>Catat bahan baku yang dipakai agar stok gudang otomatis terpotong saat batch produksi selesai.</span>
                </div>
                <div id="prod-materials-container"></div>
                <button type="button" onclick="addMaterialRow()" class="btn btn-outline" style="width:100%;border-style:dashed;justify-content:center;margin-top:4px">
                    <x-icon name="plus" :size="14" /> Tambah Bahan Baku
                </button>
            </div>
        </div>
    </div>

    <div style="margin-top:16px;display:flex;justify-content:flex-end;gap:10px">
        <a href="{{ route('barista.produksi.index') }}" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="save" :size="15" /> Simpan Produksi</button>
    </div>
</form>
@endsection

@push('scripts')
@php
    $bahanListJson = $bahanBaku->map(fn($b) => ['id' => $b->id, 'nama' => $b->nama_bahan, 'satuan' => $b->satuan, 'stok' => $b->stok])->values();
@endphp
<script>
const bahanList = @json($bahanListJson);
let matIdx = 0;

function addMaterialRow() {
    matIdx++;
    const idx = matIdx;
    const opts = bahanList.map(b => `<option value="${b.id}" data-satuan="${b.satuan}">${b.nama} (sisa ${b.stok} ${b.satuan})</option>`).join('');
    document.getElementById('prod-materials-container').insertAdjacentHTML('beforeend', `
        <div class="pm-row" style="border:2px solid var(--ink);padding:11px;margin-bottom:10px;background:#fff">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <strong style="font-family:'IBM Plex Mono',monospace;font-size:.76rem;color:var(--ink);text-transform:uppercase">Bahan #${idx}</strong>
                <button type="button" onclick="this.closest('.pm-row').remove()" style="background:var(--red);border:1.5px solid var(--ink);padding:2px 8px;color:#fff;font-size:.7rem;font-weight:700">Hapus</button>
            </div>
            <div style="display:grid;grid-template-columns:1fr 120px;gap:8px;align-items:center">
                <select name="materials[${idx}][bahan_baku_id]" class="form-control pm-select">
                    <option value="">-- Pilih Bahan Baku --</option>${opts}
                </select>
                <div style="display:flex;align-items:center;gap:6px">
                    <input type="number" step="0.01" min="0.01" name="materials[${idx}][qty_digunakan]" class="form-control" placeholder="Qty">
                    <span class="pm-sat" style="font-size:.75rem;color:var(--gray-500);min-width:34px">–</span>
                </div>
            </div>
        </div>
    `);
    const row = document.querySelector('#prod-materials-container .pm-row:last-child');
    const sel = row.querySelector('.pm-select');
    const sat = row.querySelector('.pm-sat');
    sel.addEventListener('change', function () {
        sat.textContent = this.options[this.selectedIndex]?.dataset?.satuan || '–';
    });
}
addMaterialRow();
</script>
@endpush

