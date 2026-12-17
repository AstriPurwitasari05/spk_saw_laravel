@extends('layouts.app')

@section('title', $konversi ? 'Edit Konversi' : 'Tambah Konversi')

@section('content')
<div class="card box">
    <div class="card-header box-header">{{ $konversi ? 'Edit' : 'Tambah' }} Konversi Skor</div>
    <div class="card-body">
        <form action="{{ $konversi ? route('konversi.update', $konversi) : route('konversi.store') }}" method="POST">
            @csrf
            @if ($konversi) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label fw-bold">Kriteria</label>
                @php $kid = old('kriteria_id', $konversi->kriteria_id ?? ''); @endphp
                <select name="kriteria_id" class="form-select @error('kriteria_id') is-invalid @enderror">
                    <option value="">-- Pilih Kriteria --</option>
                    @foreach ($kriterias as $k)
                        <option value="{{ $k->id }}" {{ (string) $kid === (string) $k->id ? 'selected' : '' }}>
                            {{ $k->kode }} | {{ $k->nama }}
                        </option>
                    @endforeach
                </select>
                @error('kriteria_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Tipe Konversi</label>
                @php $tipe = old('tipe', $konversi->tipe ?? ''); @endphp
                <select name="tipe" class="form-select @error('tipe') is-invalid @enderror">
                    <option value="">-- Pilih Tipe --</option>
                    <option value="kategori" {{ $tipe === 'kategori' ? 'selected' : '' }}>Kategori (teks menjadi skor)</option>
                    <option value="rentang" {{ $tipe === 'rentang' ? 'selected' : '' }}>Rentang (angka menjadi skor)</option>
                </select>
                @error('tipe')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Label / Nilai pada data</label>
                <input type="text" name="label" value="{{ old('label', $konversi->label ?? '') }}"
                       class="form-control @error('label') is-invalid @enderror"
                       placeholder="Contoh: Siap dimanfaatkan, 150/70 (wajib untuk tipe kategori)">
                @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Batas Bawah (tipe rentang)</label>
                    <input type="number" step="any" name="batas_bawah" value="{{ old('batas_bawah', $konversi->batas_bawah ?? '') }}"
                           class="form-control @error('batas_bawah') is-invalid @enderror" placeholder="Kosongkan bila tanpa batas bawah">
                    @error('batas_bawah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Batas Atas (tipe rentang)</label>
                    <input type="number" step="any" name="batas_atas" value="{{ old('batas_atas', $konversi->batas_atas ?? '') }}"
                           class="form-control @error('batas_atas') is-invalid @enderror" placeholder="Kosongkan bila tanpa batas atas">
                    @error('batas_atas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Skor</label>
                <input type="number" step="any" min="0" name="skor" value="{{ old('skor', $konversi->skor ?? '') }}"
                       class="form-control @error('skor') is-invalid @enderror">
                @error('skor')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <p class="small text-muted">
                Batas bawah dan batas atas bersifat inklusif. Contoh &quot;&lt; 999.999.999&quot;: kosongkan batas bawah, isi batas atas 999999999.
                Contoh &quot;&gt; 10.000.000.000&quot;: isi batas bawah 10000000000, kosongkan batas atas.
            </p>

            <button type="submit" class="btn btn-tambah">Simpan</button>
            <a href="{{ route('konversi.index') }}" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
@endsection