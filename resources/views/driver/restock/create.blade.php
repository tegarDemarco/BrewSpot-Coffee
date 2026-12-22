@extends('layouts.app')
@section('title','Ajukan Request Restock')
@section('page-title','Ajukan Request Restock')
@section('page-sub','Minta Rider mengantarkan stok baru ke titik mangkal Anda')

@section('content')
<div class="page-header">
    <div><h1>Ajukan Request Restock</h1><p>Pilih produk atau bahan baku yang perlu diantarkan Rider</p></div>
    <a href="{{ route('driver.restock.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<form method="POST" action="{{ route('driver.restock.store') }}">
    @csrf
    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map-pin" :size="16" /> Lokasi &amp; Prioritas</h3></div>
            <div class="card-body">
                @if($kunjunganAktif?->lokasiMangkal)
                <div class="alert alert-success" style="font-size:.8rem;margin-bottom:14px">
                    <x-icon name="map-pin" :size="15" />
                    <span>Kunjungan aktif saat ini: <strong>{{ $kunjunganAktif->lokasiMangkal->nama_lokasi }}</strong></span>
                </div>
                @endif
                <div class="form-group">
                    <label class="form-label">Titik Lokasi Pengantaran</label>
                    <select name="lokasi_mangkal_id" class="form-control">
                        <option value="">-- Otomatis dari kunjungan aktif --</option>
                        @foreach($lokasi as $lok)
                        <option value="{{ $lok->id }}" {{ old('lokasi_mangkal_id', $kunjunganAktif?->lokasi_mangkal_id)==$lok->id ? 'selected' : '' }}>{{ $lok->nama_lokasi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Prioritas *</label>
                    <select name="prioritas" class="form-control" required>
                        <option value="normal" {{ old('prioritas')==='normal' ? 'selected' : '' }}>Normal</option>
                        <option value="mendesak" {{ old('prioritas')==='mendesak' ? 'selected' : '' }}>Mendesak (Stok hampir habis)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan untuk Rider</label>
                    <textarea name="catatan_driver" class="form-control" placeholder="cth: Tolong parkir dekat pintu timur kampus...">{{ old('catatan_driver') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="package" :size="16" /> Stok yang Dibutuhkan</h3></div>
            <div class="card-body">
                <div id="driver-restock-items"></div>
                <button type="button" onclick="addDriverRestockItem()" class="btn btn-outline" style="width:100%;border-style:dashed;justify-content:center;margin-top:4px">
                    <x-icon name="plus" :size="14" /> Tambah Item Stok
                </button>
            </div>
        </div>
    </div>

    <div style="margin-top:16px;display:flex;justify-content:flex-end;gap:10px">
        <a href="{{ route('driver.restock.index') }}" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary"><x-icon name="truck" :size="15" /> Kirim Request ke Rider</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
const drMenus = @json($menus->map(fn($m) => ['id' => $m->id, 'nama' => $m->nama_menu, 'satuan' => 'cup'])->values());
const drBahan = @json($bahanBaku->map(fn($b) => ['id' => $b->id, 'nama' => $b->nama_bahan, 'satuan' => $b->satuan])->values());
let dIdx = 0;

function drOptions(type) {
    if (type === 'menu') {
        return drMenus.map(m => `<option value="${m.id}" data-satuan="${m.satuan}">${m.nama} (cup)</option>`).join('');
    }
    return drBahan.map(b => `<option value="${b.id}" data-satuan="${b.satuan}">${b.nama} (${b.satuan})</option>`).join('');
}

function addDriverRestockItem() {
    dIdx++;
    const idx = dIdx;
    document.getElementById('driver-restock-items').insertAdjacentHTML('beforeend', `
        <div class="dr-item-row" style="border:1.5px solid var(--gray-200);border-radius:10px;padding:12px;margin-bottom:10px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <strong style="font-size:.8rem;color:var(--blue)">Item #${idx}</strong>
                <button type="button" onclick="this.closest('.dr-item-row').remove()" style="background:#fee2e2;border:none;border-radius:6px;padding:2px 8px;color:#991b1b;font-size:.72rem">Hapus</button>
            </div>
            <div style="display:grid;grid-template-columns:130px 1fr;gap:8px;margin-bottom:8px">
                <select name="items[${idx}][item_type]" class="form-control dr-type" required>
                    <option value="bahan_baku">Bahan Baku</option>
                    <option value="menu">Produk Menu</option>
                </select>
                <select name="items[${idx}][item_id]" class="form-control dr-item-id" required>
                    <option value="">-- Pilih Item --</option>${drOptions('bahan_baku')}
                </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--gray-500);display:block;margin-bottom:3px">Jumlah</label>
                    <input type="number" step="0.1" min="0.1" name="items[${idx}][qty]" class="form-control" value="1" required>
                </div>
                <div>
                    <label style="font-size:.72rem;font-weight:600;color:var(--gray-500);display:block;margin-bottom:3px">Satuan</label>
                    <input type="text" name="items[${idx}][satuan]" class="form-control dr-satuan" placeholder="otomatis">
                </div>
            </div>
        </div>
    `);
    const row = document.querySelector('#driver-restock-items .dr-item-row:last-child');
    const typeSel = row.querySelector('.dr-type');
    const itemSel = row.querySelector('.dr-item-id');
    const satInput = row.querySelector('.dr-satuan');
    typeSel.addEventListener('change', function () {
        itemSel.innerHTML = `<option value="">-- Pilih Item --</option>${drOptions(this.value)}`;
        satInput.value = '';
    });
    itemSel.addEventListener('change', function () {
        const sat = this.options[this.selectedIndex]?.dataset?.satuan || '';
        if (sat) satInput.value = sat;
    });
}
addDriverRestockItem();
</script>
@endpush

