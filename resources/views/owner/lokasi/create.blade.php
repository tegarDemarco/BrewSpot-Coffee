@extends('layouts.app')
@section('title','Tambah Lokasi')
@section('page-title','Tambah Titik Mangkal')
@section('page-sub','Tambahkan lokasi mangkal baru di area Kabupaten Wonosobo')
@section('content')
<div class="page-header">
    <div><h1>Tambah Titik Mangkal</h1><p>Gunakan OpenStreetMap untuk menentukan titik mangkal di Wonosobo</p></div>
    <a href="{{ route('owner.lokasi.index') }}" class="btn btn-outline">← Kembali</a>
</div>

<div class="grid-col-6-6">
    <div class="card">
        <div class="card-header"><h3 style="display:inline-flex;align-items:center;gap:7px"><x-icon name="map-pin" :size="16" /> Informasi Titik Mangkal</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('owner.lokasi.store') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label">Nama Lokasi *</label>
                    <input type="text" id="inputNamaLokasi" name="nama_lokasi" class="form-control" value="{{ old('nama_lokasi') }}" placeholder="cth: Alun-Alun Wonosobo" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat *</label>
                    <textarea id="inputAlamat" name="alamat" class="form-control" placeholder="Alamat lengkap lokasi di Wonosobo" required>{{ old('alamat') }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi / Catatan</label>
                    <textarea id="inputDeskripsi" name="deskripsi" class="form-control" placeholder="Informasi tambahan tentang lokasi ini">{{ old('deskripsi') }}</textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Latitude <small style="color:var(--gray-400)">(opsional)</small></label>
                        <input type="number" step="any" id="inputLatitude" name="latitude" class="form-control" value="{{ old('latitude') }}" placeholder="-7.358705">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Longitude <small style="color:var(--gray-400)">(opsional)</small></label>
                        <input type="number" step="any" id="inputLongitude" name="longitude" class="form-control" value="{{ old('longitude') }}" placeholder="109.903042">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><x-icon name="save" :size="15" /> Simpan Lokasi</button>
            </form>
        </div>
    </div>

    @include('owner.lokasi._map_picker')
</div>
@endsection
