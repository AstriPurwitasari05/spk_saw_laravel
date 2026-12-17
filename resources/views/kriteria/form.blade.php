@extends('layouts.app')

@section('title', $kriteria ? 'Edit Kriteria' : 'Tambah Kriteria')

@section('content')
<div class="card box">
    <div class="card-header box-header">{{ $kriteria ? 'Edit' : 'Tambah' }} Data Kriteria</div>
    <div class="card-body">
        <div class="alert alert-info py-2 small">
            Bobot tidak diisi manual. Bobot dihitung otomatis dari menu Data &rarr; Bobot.
        </div>

        <form action="{{ $kriteria ? route('kriteria.update', $kriteria) : route('kriteria.store') }}" method="POST">
            @csrf
            @if ($kriteria) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label fw-bold">Kode / Simbol</label>
                <input type="text" name="kode" value="{{ old('kode', $kriteria->kode ?? '') }}"
                       class="form-control @error('kode') is-invalid @enderror"
                       placeholder="Contoh: C1 atau K-01 (kosongkan untuk dibuat otomatis)">
                @error('kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Nama Kriteria</label>
                <input type="text" name="nama" value="{{ old('nama', $kriteria->nama ?? '') }}"
                       class="form-control @error('nama') is-invalid @enderror">
                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            @if ($kriteria)
                <div class="mb-3">
                    <label class="form-label fw-bold">Bobot (%)</label>
                    <input type="text" class="form-control" value="{{ number_format($kriteria->bobot, 2) }}" readonly>
                </div>
            @endif

            <div class="mb-3">
                <label class="form-label fw-bold">Atribut</label>
                @php $atribut = old('atribut', $kriteria->atribut ?? ''); @endphp
                <select name="atribut" class="form-select @error('atribut') is-invalid @enderror">
                    <option value="">-- Pilih Atribut --</option>
                    <option value="biaya" {{ $atribut === 'biaya' ? 'selected' : '' }}>biaya (Cost, memakai Min)</option>
                    <option value="keuntungan" {{ $atribut === 'keuntungan' ? 'selected' : '' }}>keuntungan (Benefit, memakai Max)</option>
                </select>
                @error('atribut')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <button type="submit" class="btn btn-tambah">Simpan</button>
            <a href="{{ route('kriteria.index') }}" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
@endsection