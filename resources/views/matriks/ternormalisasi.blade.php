@extends('layouts.app')

@section('title', 'Matriks Ternormalisasi')

@section('content')
<div class="card box">
    <div class="card-header box-header">Matriks Ternormalisasi (R)</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered text-center">
                <thead>
                    <tr>
                        <th rowspan="2" class="align-middle">No</th>
                        <th rowspan="2" class="align-middle kolom-kode">Kode</th>
                        <th rowspan="2" class="align-middle text-start">Alternatif</th>
                        <th colspan="{{ max($kriterias->count(), 1) }}">Kriteria</th>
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
                            <td class="text-start">{{ $a->nama }}</td>
                            @foreach ($kriterias as $k)
                                <td>{{ round($r[$a->id][$k->id] ?? 0, 4) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ $kriterias->count() + 3 }}">Belum ada data. Isi Matriks Keputusan terlebih dahulu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection