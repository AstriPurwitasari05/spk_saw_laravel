@extends('layouts.app')

@section('title', 'Impor Data')

@section('content')
<div class="card box">
    <div class="card-header box-header">Impor Matriks Keputusan</div>
    <div class="card-body">

        @if (session('galat_impor'))
            <div class="alert alert-danger">
                <strong>Impor dibatalkan. Tidak ada data yang tersimpan.</strong>
                <ul class="mb-0 mt-2">
                    @foreach (session('galat_impor') as $g)
                        <li>{{ $g }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="alert alert-info small">
            <strong>Cara cepat dari Google Sheets:</strong> blok seluruh sel data (kolom kode gardu sampai kolom kriteria terakhir),
            tekan <kbd>Ctrl</kbd> + <kbd>C</kbd>, lalu tempel pada kotak di bawah. Baris judul dan baris Bobot boleh ikut disalin.
            Urutan kolom nilai harus sama dengan urutan kriteria berikut:
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered bg-white mb-0 text-center">
                    <thead>
                        <tr>
                            <th>Kolom nilai ke-</th>
                            @foreach ($kriterias as $k)
                                <th>{{ $loop->iteration }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Kriteria</td>
                            @foreach ($kriterias as $k)
                                <td>{{ $k->kode ?? '-' }}<div class="small text-muted">{{ $k->nama }}</div></td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <form action="{{ route('matriks.impor.proses') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
                <label class="form-label fw-bold">Tempel Data dari Spreadsheet</label>
                <textarea name="teks" rows="12" class="form-control font-monospace small"
                          placeholder="G1&#9;4&#9;30&#9;4&#9;7&#9;1&#9;8&#9;4&#10;G2&#9;3&#9;60&#9;2&#9;7&#9;1&#9;30&#9;1">{{ old('teks') }}</textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Atau Unggah Berkas CSV</label>
                <input type="file" name="berkas" accept=".csv,.txt" class="form-control">
                <div class="form-text">Bila berkas dipilih, isi kotak di atas diabaikan.</div>
            </div>

            <div class="row">
                <div class="col-lg-4 mb-3">
                    <label class="form-label fw-bold">Jenis Nilai pada Data</label>
                    <select name="mode" class="form-select">
                        <option value="skor" {{ old('mode', 'skor') === 'skor' ? 'selected' : '' }}>
                            Sudah berupa skor (disimpan langsung)
                        </option>
                        <option value="asli" {{ old('mode') === 'asli' ? 'selected' : '' }}>
                            Data asli (dikonversi memakai menu Konversi Skor)
                        </option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Teks yang Tidak Dikenali pada Tabel Konversi Skor</label>
                    @php $tidakDikenali = old('tidak_dikenali', 'batal'); @endphp
                    <select name="tidak_dikenali" class="form-select">
                        <option value="batal" {{ $tidakDikenali === 'batal' ? 'selected' : '' }}>
                            Batalkan impor dan tampilkan kesalahannya (disarankan)
                        </option>
                        <option value="lewati" {{ $tidakDikenali === 'lewati' ? 'selected' : '' }}>
                            Lewati sel tersebut (dikosongkan), baris lain tetap diimpor
                        </option>
                    </select>
                    <div class="form-text">
                        Sel yang dilewati tidak bernilai sehingga dihitung 0 pada perhitungan SAW. Lengkapi kembali melalui Isi Nilai.
                    </div>
                </div>

                <div class="col-lg-4 mb-3">
                    <label class="form-label fw-bold">Kolom Kedua pada Data</label>
                    @php $kolomNama = old('kolom_nama', 'auto'); @endphp
                    <select name="kolom_nama" class="form-select">
                        <option value="auto" {{ $kolomNama === 'auto' ? 'selected' : '' }}>Otomatis (disarankan)</option>
                        <option value="ya" {{ $kolomNama === 'ya' ? 'selected' : '' }}>Berisi nama unit gardu (Kode, Nama, nilai ...)</option>
                        <option value="tidak" {{ $kolomNama === 'tidak' ? 'selected' : '' }}>Langsung berisi nilai (Kode, nilai ...)</option>
                    </select>
                </div>

                <div class="col-lg-4 mb-3">
                    <label class="form-label fw-bold">Alternatif yang Belum Ada</label>
                    @php $altBaru = old('alternatif_baru', 'buat'); @endphp
                    <select name="alternatif_baru" class="form-select">
                        <option value="buat" {{ $altBaru === 'buat' ? 'selected' : '' }}>Buat otomatis (disarankan)</option>
                        <option value="tolak" {{ $altBaru === 'tolak' ? 'selected' : '' }}>Tolak (hanya perbarui yang sudah ada)</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-tambah">
                <i class="fa-solid fa-file-import me-1"></i> Impor Data
            </button>
            <a href="{{ route('matriks.impor.templat') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-download me-1"></i> Unduh Templat CSV
            </a>
            <a href="{{ route('matriks.keputusan') }}" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
@endsection