@extends('layouts.app')

@section('title', 'Bobot AHP')

@section('content')
@php
    $kriterias = $ahp['kriterias'];
    $n         = $ahp['n'];
    $skala     = \App\Services\AhpService::SKALA;

    // Apakah bobot pada tabel kriteria sudah sama dengan hasil AHP saat ini
    $belumSama = false;
    foreach ($kriterias as $i => $k) {
        if (abs(((float) $k->bobot) - $ahp['bobot'][$i] * 100) > 0.01) {
            $belumSama = true;
        }
    }
@endphp

{{-- 1. Skala Saaty --}}
<div class="card box mb-4">
    <div class="card-header box-header">Skala Perbandingan Saaty</div>
    <div class="card-body">
        <p class="small mb-2">
            Setiap dua kriteria dibandingkan, lalu tingkat kepentingannya dipilih memakai skala Saaty pada tabel berikut.
            Bila A lebih penting daripada B dengan nilai 3, maka B dibandingkan dengan A bernilai 1/3 (kebalikannya).
            Nilai kebalikan terisi otomatis oleh sistem.
        </p>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead>
                    <tr><th width="90" class="text-center">Nilai</th><th>Keterangan</th></tr>
                </thead>
                <tbody>
                    <tr><td class="text-center fw-bold">1</td><td>Sama penting</td></tr>
                    <tr><td class="text-center fw-bold">3</td><td>Sedikit lebih penting</td></tr>
                    <tr><td class="text-center fw-bold">5</td><td>Lebih penting</td></tr>
                    <tr><td class="text-center fw-bold">7</td><td>Sangat lebih penting</td></tr>
                    <tr><td class="text-center fw-bold">9</td><td>Mutlak lebih penting</td></tr>
                    <tr><td class="text-center fw-bold">2, 4, 6, 8</td><td>Nilai tengah di antara dua penilaian yang berdekatan</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- 2. Formulir perbandingan berpasangan --}}
<form action="{{ route('bobot.store') }}" method="POST">
    @csrf

    <div class="card box mb-4">
        <div class="card-header box-header">Perbandingan Berpasangan Kriteria</div>
        <div class="card-body">
            @if ($n < 2)
                <p class="mb-0">Isi minimal dua kriteria pada menu Kriteria terlebih dahulu.</p>
            @else
                @error('pair.*')
                    <div class="alert alert-danger py-2 small">{{ $message }}</div>
                @enderror

                <details class="mb-3">
                    <summary class="fw-bold small" style="cursor:pointer">Isi cepat dari tingkat kepentingan setiap kriteria (opsional)</summary>
                    <div class="mt-2">
                        <p class="small text-muted mb-2">
                            Pilih tingkat kepentingan setiap kriteria (1, 3, 5, 7, atau 9; makin besar makin penting).
                            Klik tombol di bawah tabel untuk mengisi seluruh pilihan perbandingan. Nilai Saaty dihitung dari selisih tingkat:
                            |tingkat A &minus; tingkat B| + 1. Pilihan tetap dapat diubah satu per satu sebelum disimpan.
                        </p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm bg-white" style="max-width:640px">
                                <thead><tr><th>Kriteria</th><th width="190">Tingkat kepentingan</th></tr></thead>
                                <tbody>
                                    @foreach ($kriterias as $k)
                                        <tr>
                                            <td><strong>{{ $k->kode }}</strong> | {{ $k->nama }}</td>
                                            <td>
                                                <select class="form-select form-select-sm tingkat" data-id="{{ $k->id }}">
                                                    @foreach ([1 => '1 (kurang penting)', 3 => '3 (cukup penting)', 5 => '5 (penting)', 7 => '7 (sangat penting)', 9 => '9 (mutlak penting)'] as $v => $teks)
                                                        <option value="{{ $v }}">{{ $teks }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button type="button" id="btnIsiCepat" class="btn btn-sm btn-secondary">Isi Pilihan Perbandingan dari Tingkat</button>
                    </div>
                </details>

                <p class="small fw-bold mb-2">
                    Pilih kriteria mana yang lebih penting pada setiap pasangan ({{ count($ahp['pasangan']) }} pasangan untuk {{ $n }} kriteria).
                </p>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead>
                            <tr>
                                <th width="50" class="text-center">No</th>
                                <th width="22%" class="text-end">Kriteria A</th>
                                <th>Perbandingan</th>
                                <th width="22%">Kriteria B</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($ahp['pasangan'] as $p)
                                @php
                                    $kunci   = $p['a']->id . '-' . $p['b']->id;
                                    $dipilih = old('pair.' . $kunci, $p['pilihan']);
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="text-end"><strong>{{ $p['a']->kode }}</strong><div class="small text-muted">{{ $p['a']->nama }}</div></td>
                                    <td>
                                        <select name="pair[{{ $kunci }}]" class="form-select form-select-sm pilihan-pair"
                                                data-a="{{ $p['a']->id }}" data-b="{{ $p['b']->id }}">
                                            @foreach ($skala as $nilai => $arti)
                                                <option value="a:{{ $nilai }}" {{ $dipilih === 'a:' . $nilai ? 'selected' : '' }}>
                                                    {{ $p['a']->kode }} {{ $arti }} daripada {{ $p['b']->kode }} ({{ $nilai }})
                                                </option>
                                            @endforeach
                                            <option value="sama" {{ $dipilih === 'sama' ? 'selected' : '' }}>
                                                {{ $p['a']->kode }} dan {{ $p['b']->kode }} sama penting (1)
                                            </option>
                                            @foreach (array_reverse($skala, true) as $nilai => $arti)
                                                <option value="b:{{ $nilai }}" {{ $dipilih === 'b:' . $nilai ? 'selected' : '' }}>
                                                    {{ $p['b']->kode }} {{ $arti }} daripada {{ $p['a']->kode }} ({{ $nilai }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><strong>{{ $p['b']->kode }}</strong><div class="small text-muted">{{ $p['b']->nama }}</div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="btn btn-tambah btn-sm">Simpan &amp; Hitung Bobot</button>
                <span class="small text-muted ms-2">Bobot diterapkan ke data kriteria bila CR kurang dari atau sama dengan 0,1.</span>
            @endif
        </div>
    </div>
</form>

@if ($n >= 2)
    {{-- 3. Status konsistensi --}}
    @if (! $ahp['konsisten'])
        <div class="alert alert-danger small">
            <strong>Perbandingan belum konsisten.</strong> Nilai CR = {{ number_format($ahp['cr'], 4) }} (lebih dari 0,1).
            Bobot di bawah ini belum diterapkan ke data kriteria. Perbaiki beberapa pilihan perbandingan, lalu simpan lagi.
        </div>
    @elseif ($belumSama)
        <div class="alert alert-info small">
            Bobot pada menu Kriteria belum sama dengan hasil perhitungan AHP di bawah ini.
            Klik <strong>Simpan &amp; Hitung Bobot</strong> untuk menerapkannya.
        </div>
    @endif

    {{-- 4. Matriks perbandingan --}}
    <div class="card box mb-4">
        <div class="card-header box-header">Langkah 1: Matriks Perbandingan Berpasangan</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-center">
                    <thead>
                        <tr>
                            <th class="kolom-kode">Kriteria</th>
                            @foreach ($kriterias as $k)
                                <th>{{ $k->kode_tampil }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kriterias as $i => $k)
                            <tr>
                                <td class="kolom-kode">{{ $k->kode_tampil }}</td>
                                @foreach ($kriterias as $j => $k2)
                                    <td>{{ number_format($ahp['matriks'][$i][$j], 4) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td>Jumlah kolom</td>
                            @foreach ($kriterias as $j => $k)
                                <td>{{ number_format($ahp['jumlahKolom'][$j], 4) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- 5. Normalisasi dan bobot --}}
    <div class="card box mb-4">
        <div class="card-header box-header">Langkah 2: Normalisasi Matriks dan Bobot (Rata-rata Baris)</div>
        <div class="card-body">
            <p class="small">Setiap nilai dibagi jumlah kolomnya. Bobot kriteria adalah rata-rata setiap baris.</p>
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-center">
                    <thead>
                        <tr>
                            <th class="kolom-kode">Kriteria</th>
                            @foreach ($kriterias as $k)
                                <th>{{ $k->kode_tampil }}</th>
                            @endforeach
                            <th>Bobot (w)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kriterias as $i => $k)
                            <tr>
                                <td class="kolom-kode">{{ $k->kode_tampil }}</td>
                                @foreach ($kriterias as $j => $k2)
                                    <td>{{ number_format($ahp['normal'][$i][$j], 4) }}</td>
                                @endforeach
                                <td class="fw-bold">{{ number_format($ahp['bobot'][$i], 4) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="{{ $n + 1 }}" class="text-end">Total bobot</td>
                            <td>{{ number_format(array_sum($ahp['bobot']), 4) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- 6. Uji konsistensi --}}
    <div class="card box mb-4">
        <div class="card-header box-header">Langkah 3: Uji Konsistensi</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-center">
                    <thead>
                        <tr>
                            <th class="kolom-kode">Kriteria</th>
                            <th>A &times; w</th>
                            <th>(A &times; w) &divide; w</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kriterias as $i => $k)
                            <tr>
                                <td class="kolom-kode">{{ $k->kode_tampil }}</td>
                                <td>{{ number_format($ahp['aw'][$i], 4) }}</td>
                                <td>{{ number_format($ahp['lambdaI'][$i], 4) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <table class="table table-bordered table-sm" style="max-width:620px">
                <tbody>
                    <tr><td>Jumlah kriteria (n)</td><td class="fw-bold">{{ $n }}</td></tr>
                    <tr><td>&lambda; maks (rata-rata kolom (A &times; w) &divide; w)</td><td class="fw-bold">{{ number_format($ahp['lambdaMax'], 4) }}</td></tr>
                    <tr><td>CI = (&lambda; maks &minus; n) &divide; (n &minus; 1)</td><td class="fw-bold">{{ number_format($ahp['ci'], 4) }}</td></tr>
                    <tr><td>RI (tabel Saaty untuk n = {{ $n }})</td><td class="fw-bold">{{ number_format($ahp['ri'], 2) }}</td></tr>
                    <tr><td>CR = CI &divide; RI</td><td class="fw-bold">{{ number_format($ahp['cr'], 4) }}</td></tr>
                    <tr>
                        <td>Keputusan (CR harus &le; 0,1)</td>
                        <td>
                            @if ($ahp['konsisten'])
                                <span class="badge bg-success">KONSISTEN</span>
                            @else
                                <span class="badge bg-danger">TIDAK KONSISTEN</span>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- 7. Bobot akhir --}}
    <div class="card box">
        <div class="card-header box-header">Bobot Akhir Kriteria</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-center">
                    <thead>
                        <tr>
                            <th class="kolom-kode">Kode</th>
                            <th class="text-start">Kriteria</th>
                            <th>Tipe (B/C)</th>
                            <th>Bobot (w)</th>
                            <th>Bobot (%)</th>
                            <th>Peringkat</th>
                            <th>Bobot pada data kriteria (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kriterias as $i => $k)
                            <tr>
                                <td class="kolom-kode">{{ $k->kode_tampil }}</td>
                                <td class="text-start">{{ $k->nama }}</td>
                                <td>{{ $k->atribut === 'biaya' ? 'C' : 'B' }}</td>
                                <td>{{ number_format($ahp['bobot'][$i], 4) }}</td>
                                <td>{{ number_format($ahp['bobot'][$i] * 100, 2) }}%</td>
                                <td>{{ $ahp['peringkat'][$i] }}</td>
                                <td>{{ number_format($k->bobot, 2) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="3">Total</td>
                            <td>{{ number_format(array_sum($ahp['bobot']), 4) }}</td>
                            <td>{{ number_format(array_sum($ahp['bobot']) * 100, 2) }}%</td>
                            <td></td>
                            <td>{{ number_format($kriterias->sum('bobot'), 2) }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var tombol = document.getElementById('btnIsiCepat');
        if (!tombol) { return; }

        tombol.addEventListener('click', function () {
            var tingkat = {};
            document.querySelectorAll('.tingkat').forEach(function (s) {
                tingkat[s.dataset.id] = parseInt(s.value, 10);
            });

            document.querySelectorAll('.pilihan-pair').forEach(function (s) {
                var la = tingkat[s.dataset.a];
                var lb = tingkat[s.dataset.b];
                var nilai = Math.abs(la - lb) + 1;

                s.value = (nilai === 1) ? 'sama' : (la > lb ? 'a:' + nilai : 'b:' + nilai);
            });
        });
    })();
    </script>
@endif
@endsection