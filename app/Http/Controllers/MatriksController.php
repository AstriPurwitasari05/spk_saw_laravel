<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Nilai;
use App\Services\ImporMatriksService;
use App\Services\SawService;
use Illuminate\Http\Request;

class MatriksController extends Controller
{
    public function keputusan()
    {
        return view('matriks.keputusan', [
            'alternatifs' => Alternatif::has('nilais')->with('nilais')->orderBy('id')->get(),
            'kriterias'   => Kriteria::orderBy('id')->get(),
            'tanpaNilai'  => Alternatif::doesntHave('nilais')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        $alternatifs = Alternatif::orderBy('id')->get();
        $kriterias   = Kriteria::with('konversis')->orderBy('id')->get();

        if ($alternatifs->isEmpty() || $kriterias->isEmpty()) {
            return redirect()->route('matriks.keputusan')
                ->with('warning', 'Isi data alternatif dan kriteria terlebih dahulu.');
        }

        return view('matriks.form', compact('alternatifs', 'kriterias'));
    }

    public function store(Request $request)
    {
        $request->validate(['alternatif_id' => 'required|exists:alternatifs,id']);

        $kriterias = Kriteria::with('konversis')->orderBy('id')->get();
        $hasil     = [];
        $galat     = [];

        foreach ($kriterias as $k) {
            $input = $request->input('nilai.' . $k->id);

            if ($input === null || $input === '') {
                $galat['nilai.' . $k->id] = 'Nilai ' . $k->nama . ' wajib diisi.';
                continue;
            }

            $konversi = $k->konversiSkor($input);

            if ($konversi === null) {
                $galat['nilai.' . $k->id] = 'Nilai ' . $k->nama . ' tidak valid atau berada di luar rentang konversi.';
                continue;
            }

            $hasil[$k->id] = $konversi;
        }

        if (! empty($galat)) {
            return back()->withErrors($galat)->withInput();
        }

        foreach ($hasil as $kriteriaId => $h) {
            Nilai::updateOrCreate(
                ['alternatif_id' => $request->alternatif_id, 'kriteria_id' => $kriteriaId],
                ['nilai' => $h['skor'], 'data_asli' => $h['data_asli']]
            );
        }

        return redirect()->route('matriks.keputusan')->with('success', 'Nilai berhasil disimpan.');
    }

    public function destroy(Alternatif $alternatif)
    {
        Nilai::where('alternatif_id', $alternatif->id)->delete();

        return redirect()->route('matriks.keputusan')->with('success', 'Nilai alternatif berhasil dihapus.');
    }

    public function ternormalisasi(SawService $saw)
    {
        return view('matriks.ternormalisasi', $saw->hitung());
    }

    // ---------- Impor data ----------

    public function impor()
    {
        return view('matriks.impor', ['kriterias' => Kriteria::orderBy('id')->get()]);
    }

    public function prosesImpor(Request $request, ImporMatriksService $impor)
    {
        $request->validate([
            'teks'            => ['nullable', 'string'],
            'berkas'          => ['nullable', 'file', 'extensions:csv,txt', 'max:2048'],
            'mode'            => ['required', 'in:skor,asli'],
            'kolom_nama'      => ['nullable', 'in:auto,ya,tidak'],
            'alternatif_baru' => ['nullable', 'in:buat,tolak'],
            'tidak_dikenali'  => ['nullable', 'in:batal,lewati'],
        ], [
            'berkas.extensions' => 'Berkas harus berformat CSV atau TXT.',
            'berkas.max'        => 'Ukuran berkas maksimal 2 MB.',
        ]);

        $teks = (string) $request->input('teks', '');

        if ($request->hasFile('berkas')) {
            $teks = (string) file_get_contents($request->file('berkas')->getRealPath());
        }

        if (trim($teks) === '') {
            return back()->withInput()->with('galat_impor', ['Tempel data atau pilih berkas CSV terlebih dahulu.']);
        }

        $adaNama = match ($request->input('kolom_nama', 'auto')) {
            'ya'    => true,
            'tidak' => false,
            default => null, // deteksi otomatis
        };

        $buatBaru = $request->input('alternatif_baru', 'buat') !== 'tolak';
        $lewati   = $request->input('tidak_dikenali', 'batal') === 'lewati';

        $hasil = $impor->proses($teks, $request->input('mode'), $adaNama, $buatBaru, $lewati);

        if (! empty($hasil['galat'])) {
            return back()->withInput()->with('galat_impor', $hasil['galat']);
        }

        $pesan = "Impor berhasil: {$hasil['baris']} baris diproses ({$hasil['baru']} alternatif baru dibuat, "
            . "{$hasil['diperbarui']} alternatif yang sudah ada diperbarui).";

        if ($hasil['tanpaNama'] > 0) {
            $pesan .= " {$hasil['tanpaNama']} alternatif baru memakai kode sebagai nama sementara."
                . ' Ubah melalui menu Data - Alternatif, atau impor ulang berkas yang memuat kolom nama.';
        }

        $kembali = redirect()->route('matriks.keputusan')->with('success', $pesan);

        if (! empty($hasil['perkiraan'])) {
            $kembali->with('peringatan_impor', $hasil['perkiraan']);
        }

        if (! empty($hasil['dilewati'])) {
            $kembali->with('dilewati_impor', $hasil['dilewati']);
        }

        if (! empty($hasil['namaGanda'])) {
            $kembali->with('nama_ganda_impor', $hasil['namaGanda']);
        }

        return $kembali;
    }

    public function templat()
    {
        $kriterias   = Kriteria::orderBy('id')->get();
        $alternatifs = Alternatif::orderBy('id')->get();

        return response()->streamDownload(function () use ($kriterias, $alternatifs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // agar terbaca benar di Excel

            fputcsv(
                $out,
                array_merge(['Kode', 'Nama Unit Gardu'], $kriterias->map(fn ($k) => $k->kode ?? 'C')->all()),
                ';'
            );

            foreach ($alternatifs as $a) {
                fputcsv($out, array_merge([$a->kode, $a->nama], array_fill(0, $kriterias->count(), '')), ';');
            }

            fclose($out);
        }, 'templat-matriks-keputusan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}