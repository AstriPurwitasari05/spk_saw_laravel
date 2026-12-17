@extends('layouts.app')

@section('title', 'Konversi Skor')

@section('content')
<div class="card box mb-4">
    <div class="card-header box-header">Kategori Konversi Skor</div>
    <div class="card-body">
        <a href="{{ route('konversi.create') }}" class="btn btn-tambah btn-sm">
            <i class="fa-solid fa-plus me-1"></i> Tambah Konversi
        </a>
        <p class="mt-3 mb-0 small">
            Konversi dipakai saat mengisi Matriks Keputusan: data asli (kategori atau angka) otomatis diubah menjadi skor.
            Kriteria tanpa konversi diisi langsung sebagai skor.
        </p>
    </div>
</div>

@forelse ($kriterias as $k)
    <div class="card box mb-3">
        <div class="card-header box-header">
            Konversi {{ $k->kode }} | {{ $k->nama }}
            @if ($k->konversis->isNotEmpty())
                ({{ $k->jenisInput() }})
            @endif
        </div>
        <div class="card-body">
            @if ($k->konversis->isEmpty())
                <p class="mb-0 small text-muted">Belum ada konversi. Nilai diisi langsung sebagai skor.</p>
            @else
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr><th>Nilai pada data</th><th width="120">Skor</th><th width="110">Action</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($k->konversis as $baris)
                            <tr>
                                <td>{{ $baris->tampil }}</td>
                                <td>{{ $baris->skor }}</td>
                                <td>
                                    <a href="{{ route('konversi.edit', $baris) }}" class="btn-aksi btn-edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <form action="{{ route('konversi.destroy', $baris) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus data ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-aksi btn-hapus"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@empty
    <div class="alert alert-warning">Isi data kriteria terlebih dahulu.</div>
@endforelse
@endsection