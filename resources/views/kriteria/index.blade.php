@extends('layouts.app')

@section('title', 'Data Kriteria')

@section('content')
<div class="card box">
    <div class="card-header box-header">Data Kriteria</div>
    <div class="card-body">
        <a href="{{ route('kriteria.create') }}" class="btn btn-tambah btn-sm">
            <i class="fa-solid fa-user-plus me-1"></i> Tambah Data
        </a>
        <p class="mt-3 fw-bold small">
            Tabel berikut ini menampilkan bobot preferensi dari setiap kriteria.
            Bobot terisi otomatis dari menu Data &rarr; Bobot.
        </p>

        @include('partials.susun-kode', ['rute' => route('kriteria.susun'), 'contoh' => 'C'])

        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>No</th>
                        <th class="kolom-kode">Simbol</th>
                        <th>Kriteria</th>
                        <th>Bobot (%)</th>
                        <th>Atribut</th>
                        <th width="110">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kriterias as $k)
                        <tr>
                            <td class="fw-bold">{{ $loop->iteration }}</td>
                            <td class="kolom-kode">{{ $k->kode_tampil }}</td>
                            <td>{{ $k->nama }}</td>
                            <td>{{ number_format($k->bobot, 2) }}</td>
                            <td>{{ $k->atribut === 'biaya' ? 'biaya (Cost)' : 'keuntungan (Benefit)' }}</td>
                            <td>
                                <a href="{{ route('kriteria.edit', $k) }}" class="btn-aksi btn-edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                <form action="{{ route('kriteria.destroy', $k) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus data ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-aksi btn-hapus"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
                @if ($kriterias->isNotEmpty())
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="3" class="text-center">Total</td>
                            <td>{{ number_format($kriterias->sum('bobot'), 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection