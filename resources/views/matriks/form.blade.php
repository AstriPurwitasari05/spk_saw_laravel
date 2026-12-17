@extends('layouts.app')

@section('title', 'Isi Nilai')

@section('content')
<div class="card box">
    <div class="card-header box-header">Isi Nilai Matriks Keputusan</div>
    <div class="card-body">
        <form action="{{ route('matriks.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label fw-bold">Alternatif (Unit Gardu)</label>
                <select name="alternatif_id" class="form-select @error('alternatif_id') is-invalid @enderror">
                    <option value="">-- Pilih Alternatif --</option>
                    @foreach ($alternatifs as $a)
                        <option value="{{ $a->id }}" {{ (string) old('alternatif_id') === (string) $a->id ? 'selected' : '' }}>
                            {{ $a->kode ?? '-' }} | {{ $a->nama }}
                        </option>
                    @endforeach
                </select>
                @error('alternatif_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            @foreach ($kriterias as $k)
                @php $jenis = $k->jenisInput(); @endphp
                <div class="mb-3">
                    <label class="form-label fw-bold">
                        {{ $k->kode ?? '-' }} | {{ $k->nama }} ({{ $k->atribut === 'biaya' ? 'Cost' : 'Benefit' }})
                    </label>

                    @if ($jenis === 'kategori')
                        <select name="nilai[{{ $k->id }}]" class="form-select @error('nilai.' . $k->id) is-invalid @enderror">
                            <option value="">-- Pilih --</option>
                            @foreach ($k->konversis as $baris)
                                <option value="{{ $baris->id }}" {{ (string) old('nilai.' . $k->id) === (string) $baris->id ? 'selected' : '' }}>
                                    {{ $baris->label }} (skor {{ $baris->skor }})
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="number" step="any" min="0" name="nilai[{{ $k->id }}]"
                               value="{{ old('nilai.' . $k->id) }}"
                               class="form-control @error('nilai.' . $k->id) is-invalid @enderror"
                               placeholder="{{ $jenis === 'rentang' ? 'Masukkan data asli, skor dikonversi otomatis' : 'Masukkan skor' }}">
                    @endif

                    @error('nilai.' . $k->id)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            @endforeach

            <button type="submit" class="btn btn-tambah">Simpan</button>
            <a href="{{ route('matriks.keputusan') }}" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
@endsection