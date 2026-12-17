@extends('layouts.app')

@section('title', 'Nilai Preferensi')

@section('content')
@php
    $disaring = $kategori !== 'semua' || $cari !== '' || $tampil !== 'semua' || $urutan !== 'kode';
@endphp

<div class="card box">
    <div class="card-header box-header">Nilai Preferensi (P)</div>
    <div class="card-body">
        <p class="small">Tabel berikut ini menampilkan nilai preferensi (P) yang merupakan penjumlahan dari perkalian matriks ternormalisasi (R) dengan vektor bobot (W).</p>

        @if ($alternatifs->count() < $totalAlternatif)
            <div class="alert alert-warning small">
                Perhitungan hanya memakai <strong>{{ $alternatifs->count() }}</strong> dari
                <strong>{{ $totalAlternatif }}</strong> alternatif karena sisanya belum bernilai.
                Nilai min/maks pada normalisasi dan peringkat dapat berbeda dari perhitungan yang memakai seluruh alternatif.
            </div>
        @else
            <div class="small text-muted mb-2">Perhitungan memakai seluruh {{ $totalAlternatif }} alternatif.</div>
        @endif

        {{-- Filter tampilan --}}
        <form method="GET" action="{{ route('preferensi') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-3">
                <label for="kategori" class="form-label small fw-bold mb-1">Kategori gardu</label>
                <select name="kategori" id="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="semua" @selected($kategori === 'semua')>Semua ({{ $alternatifs->count() }})</option>
                    @foreach (array_merge(\App\Models\Alternatif::KATEGORI, ['Lainnya']) as $k)
                        @if (($jumlahKategori[$k] ?? 0) > 0 || $kategori === $k)
                            <option value="{{ $k }}" @selected($kategori === $k)>{{ $k }} ({{ $jumlahKategori[$k] ?? 0 }})</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="urutan" class="form-label small fw-bold mb-1">Urutan</label>
                <select name="urutan" id="urutan" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="kode" @selected($urutan === 'kode')>Urutan kode (G1, G2, ...)</option>
                    <option value="terbaik" @selected($urutan === 'terbaik')>Peringkat pertama lebih dahulu</option>
                    <option value="terendah" @selected($urutan === 'terendah')>Peringkat terakhir lebih dahulu</option>
                    <option value="nama" @selected($urutan === 'nama')>Nama (A sampai Z)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="tampil" class="form-label small fw-bold mb-1">Jumlah baris</label>
                <select name="tampil" id="tampil" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="semua" @selected($tampil === 'semua')>Semua</option>
                    <option value="5" @selected($tampil === '5')>5 baris</option>
                    <option value="10" @selected($tampil === '10')>10 baris</option>
                    <option value="20" @selected($tampil === '20')>20 baris</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="cari" class="form-label small fw-bold mb-1">Cari nama atau kode</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="cari" id="cari" value="{{ $cari }}" class="form-control" maxlength="100" placeholder="Contoh: Ancol atau G18">
                    <button type="submit" class="btn btn-tambah"><i class="fa-solid fa-magnifying-glass"></i></button>
                    @if ($disaring)
                        <a href="{{ route('preferensi') }}" class="btn btn-outline-secondary" title="Atur ulang filter">Atur ulang</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="small text-muted mb-2">
            Menampilkan {{ $baris->count() }} dari {{ $jumlahTersaring }} alternatif
            @if ($kategori !== 'semua') berkategori <strong>{{ $kategori }}</strong>@endif.
            Peringkat dihitung dari seluruh {{ $alternatifs->count() }} alternatif, sehingga tidak berubah ketika tampilan disaring.
        </div>

        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th width="60">No</th>
                        <th class="kolom-kode">Kode</th>
                        <th>Alternatif</th>
                        <th class="text-center">Kategori</th>
                        <th class="text-center">Hasil</th>
                        <th class="text-center">Peringkat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($baris as $b)
                        <tr>
                            <td class="fw-bold">{{ $loop->iteration }}</td>
                            <td class="kolom-kode">{{ $b['alternatif']->kode_tampil }}</td>
                            <td>{{ $b['alternatif']->nama }}</td>
                            <td class="text-center">{{ $b['alternatif']->kategori }}</td>
                            <td class="text-center">{{ $b['nilai'] }}</td>
                            <td class="text-center">{{ $b['peringkat'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center">{{ $disaring ? 'Tidak ada alternatif yang sesuai dengan filter.' : 'Belum ada data.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($terbaik)
            <div class="alert alert-light border mb-0">
                Alternatif terbaik{{ $kategori !== 'semua' ? ' pada kategori ' . $kategori : '' }}:
                <strong>{{ $terbaik['alternatif']->nama }}</strong>
                dengan nilai {{ $terbaik['nilai'] }} (peringkat {{ $terbaik['peringkat'] }}).
            </div>
        @endif
    </div>
</div>
@endsection
