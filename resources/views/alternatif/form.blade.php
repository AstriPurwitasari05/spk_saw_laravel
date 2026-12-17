@extends('layouts.app')

@section('title', $alternatif ? 'Edit Alternatif' : 'Tambah Alternatif')

@section('content')
<div class="card box">
    <div class="card-header box-header">{{ $alternatif ? 'Edit' : 'Tambah' }} Data Alternatif</div>
    <div class="card-body">
        <form action="{{ $alternatif ? route('alternatif.update', $alternatif) : route('alternatif.store') }}" method="POST">
            @csrf
            @if ($alternatif) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label fw-bold">Kode / Simbol</label>
                <input type="text" name="kode" value="{{ old('kode', $alternatif->kode ?? '') }}"
                       class="form-control @error('kode') is-invalid @enderror"
                       placeholder="Contoh: A1 atau GI-01 (kosongkan untuk dibuat otomatis)">
                @error('kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Nama Unit Gardu</label>
                <input type="text" name="nama" value="{{ old('nama', $alternatif->nama ?? '') }}"
                       class="form-control @error('nama') is-invalid @enderror">
                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <button type="submit" class="btn btn-tambah">Simpan</button>
            <a href="{{ route('alternatif.index') }}" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
@endsection