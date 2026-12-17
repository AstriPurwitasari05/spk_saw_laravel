@extends('layouts.app')

@section('title', 'Matriks Keputusan')

@section('content')
@if (isset($tanpaNilai) && $tanpaNilai->isNotEmpty())
    <div class="alert alert-warning small">
        <strong>{{ $tanpaNilai->count() }} alternatif belum memiliki nilai</strong>
        sehingga tidak ikut dihitung pada Ternormalisasi, Nilai Preferensi, dan Grafik:
        {{ $tanpaNilai->map(fn ($a) => $a->kode ?? $a->nama)->implode(', ') }}.
        Lengkapi melalui <em>Isi Nilai</em> atau <em>Impor Data</em>.
    </div>
@endif

@if (session('nama_ganda_impor'))
    <div class="alert alert-info small">
        <strong>Informasi:</strong> beberapa nama gardu muncul lebih dari satu kali pada berkas dengan kode yang berbeda.
        Seluruhnya tetap disimpan sebagai alternatif terpisah (satu kode satu alternatif):
        <ul class="mb-0 mt-1">
            @foreach (session('nama_ganda_impor') as $catatan)
                <li>{{ $catatan }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('peringatan_impor'))
    <div class="alert alert-warning small">
        <strong>Pencocokan teks otomatis.</strong>
        Teks berikut tidak persis sama dengan label pada menu Konversi Skor sehingga dicocokkan dengan label terdekat.
        Periksa kembali kebenarannya:
        <ul class="mb-0 mt-1">
            @foreach (session('peringatan_impor') as $catatan)
                <li>{{ $catatan }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('dilewati_impor'))
    <div class="alert alert-danger small">
        <strong>Sel yang dilewati.</strong>
        Sel berikut tidak dikenali sehingga tidak disimpan (dihitung 0). Perbaiki melalui <em>Isi Nilai</em> atau impor ulang:
        <ul class="mb-0 mt-1">
            @foreach (session('dilewati_impor') as $catatan)
                <li>{{ $catatan }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card box">
    <div class="card-header box-header">Matriks Keputusan (X)</div>
    <div class="card-body">
        <a href="{{ route('matriks.create') }}" class="btn btn-tambah btn-sm">
            <i class="fa-solid fa-user-plus me-1"></i> Isi Nilai
        </a>
        <a href="{{ route('matriks.impor') }}" class="btn btn-tambah btn-sm">
            <i class="fa-solid fa-file-import me-1"></i> Impor Data
        </a>

        <div class="table-responsive">
            <table class="table table-bordered mt-3 text-center">
                <thead>
                    <tr>
                        <th rowspan="2" class="align-middle">No</th>
                        <th rowspan="2" class="align-middle kolom-kode">Kode</th>
                        <th rowspan="2" class="align-middle text-start">Alternatif</th>
                        <th colspan="{{ max($kriterias->count(), 1) }}">Kriteria (skor)</th>
                        <th rowspan="2" class="align-middle">Action</th>
                    </tr>
                    <tr>
                        @foreach ($kriterias as $k)
                            <th>{{ $k->kode_tampil }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alternatifs as $a)
                        <tr>
                            <td class="fw-bold">{{ $loop->iteration }}</td>
                            <td class="kolom-kode">{{ $a->kode_tampil }}</td>
                            <td class="fw-bold text-start">{{ $a->nama }}</td>
                            @foreach ($kriterias as $k)
                                @php $n = $a->nilais->firstWhere('kriteria_id', $k->id); @endphp
                                <td>
                                    {{ $n?->nilai ?? '-' }}
                                    @if ($n && filled($n->data_asli))
                                        <div class="small text-muted">{{ $n->data_asli }}</div>
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                <form action="{{ route('matriks.destroy', $a) }}" method="POST"
                                      onsubmit="return confirm('Hapus nilai alternatif ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-aksi btn-hapus"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $kriterias->count() + 4 }}">Belum ada nilai. Klik "Isi Nilai".</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection