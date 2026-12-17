@extends('layouts.app')

@section('title', 'Data Alternatif')

@section('content')
<div class="card box">
    <div class="card-header box-header">Data Alternatif</div>
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <a href="{{ route('alternatif.create') }}" class="btn btn-tambah btn-sm">
                <i class="fa-solid fa-user-plus me-1"></i> Tambah Data
            </a>

            @if ($alternatifs->isNotEmpty())
                <button type="submit" form="formHapusTerpilih" id="btnHapusTerpilih"
                        class="btn btn-sm btn-outline-danger" disabled>
                    <i class="fa-solid fa-trash me-1"></i> Hapus Terpilih
                </button>

                <form action="{{ route('alternatif.hapus-semua') }}" method="POST" class="d-inline"
                      onsubmit="return confirm('PERHATIAN: seluruh {{ $alternatifs->count() }} data alternatif beserta nilainya pada Matriks Keputusan akan dihapus permanen. Lanjutkan?')">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-danger">
                        <i class="fa-solid fa-trash-can me-1"></i> Hapus Semua
                    </button>
                </form>

                <span id="infoTerpilih" class="small text-muted ms-1">0 dipilih</span>
            @endif
        </div>

        <p class="mt-3 fw-bold small">Tabel berikut ini menampilkan nama-nama unit gardu yang akan dievaluasi.</p>

        @include('partials.susun-kode', ['rute' => route('alternatif.susun'), 'contoh' => 'G'])

        {{-- Formulir hapus terpilih (kotak centang pada tabel terhubung lewat atribut form) --}}
        <form id="formHapusTerpilih" action="{{ route('alternatif.hapus-terpilih') }}" method="POST">
            @csrf
        </form>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th width="44" class="text-center">
                        @if ($alternatifs->isNotEmpty())
                            <input type="checkbox" id="cekSemua" class="form-check-input" title="Pilih semua">
                        @endif
                    </th>
                    <th width="60">No</th>
                    <th width="120" class="kolom-kode">Kode</th>
                    <th>Nama Unit Gardu</th>
                    <th width="110">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alternatifs as $a)
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" name="ids[]" value="{{ $a->id }}"
                                   form="formHapusTerpilih" class="form-check-input cek-baris">
                        </td>
                        <td class="fw-bold">{{ $loop->iteration }}</td>
                        <td class="kolom-kode">{{ $a->kode_tampil }}</td>
                        <td>{{ $a->nama }}</td>
                        <td>
                            <a href="{{ route('alternatif.edit', $a) }}" class="btn-aksi btn-edit"><i class="fa-solid fa-pen-to-square"></i></a>
                            <form action="{{ route('alternatif.destroy', $a) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus data ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-aksi btn-hapus"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($alternatifs->isNotEmpty())
<script>
(function () {
    var semua  = document.getElementById('cekSemua');
    var baris  = Array.prototype.slice.call(document.querySelectorAll('.cek-baris'));
    var tombol = document.getElementById('btnHapusTerpilih');
    var info   = document.getElementById('infoTerpilih');
    var form   = document.getElementById('formHapusTerpilih');

    function terpilih() {
        return baris.filter(function (c) { return c.checked; }).length;
    }

    function perbarui() {
        var n = terpilih();
        tombol.disabled = (n === 0);
        info.textContent = n + ' dipilih';
        semua.checked = (baris.length > 0 && n === baris.length);
        semua.indeterminate = (n > 0 && n < baris.length);
    }

    semua.addEventListener('change', function () {
        baris.forEach(function (c) { c.checked = semua.checked; });
        perbarui();
    });

    baris.forEach(function (c) { c.addEventListener('change', perbarui); });

    form.addEventListener('submit', function (e) {
        var n = terpilih();
        if (n === 0 || !confirm('Hapus ' + n + ' data alternatif beserta nilainya pada Matriks Keputusan?')) {
            e.preventDefault();
        }
    });

    perbarui();
})();
</script>
@endif
@endsection