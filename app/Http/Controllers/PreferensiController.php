<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Services\SawService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PreferensiController extends Controller
{
    public function index(Request $request, SawService $saw)
    {
        $filter = $request->validate([
            'kategori' => ['nullable', Rule::in(array_merge(['semua'], Alternatif::KATEGORI, ['Lainnya']))],
            'urutan'   => ['nullable', Rule::in(['kode', 'terbaik', 'terendah', 'nama'])],
            'tampil'   => ['nullable', Rule::in(['semua', '5', '10', '20'])],
            'cari'     => ['nullable', 'string', 'max:100'],
        ]);

        $kategori = $filter['kategori'] ?? 'semua';
        $urutan   = $filter['urutan'] ?? 'kode';
        $tampil   = $filter['tampil'] ?? 'semua';
        $cari     = trim((string) ($filter['cari'] ?? ''));

        $hasil       = $saw->hitung();
        $alternatifs = $hasil['alternatifs'];
        $p           = $hasil['p'];

        // Peringkat dihitung dari seluruh alternatif, sehingga tidak berubah saat tampilan disaring
        $peringkat = [];
        foreach (collect($p)->sortDesc()->keys()->values() as $i => $id) {
            $peringkat[$id] = $i + 1;
        }

        $jumlahKategori = $alternatifs->countBy(fn ($a) => $a->kategori)->all();

        $baris = $alternatifs->map(fn ($a) => [
            'alternatif' => $a,
            'nilai'      => round($p[$a->id], 4),
            'peringkat'  => $peringkat[$a->id],
        ]);

        if ($kategori !== 'semua') {
            $baris = $baris->filter(fn ($b) => $b['alternatif']->kategori === $kategori);
        }

        if ($cari !== '') {
            $baris = $baris->filter(
                fn ($b) => mb_stripos($b['alternatif']->nama, $cari) !== false
                    || mb_stripos((string) $b['alternatif']->kode, $cari) !== false
            );
        }

        $terbaik = $baris->sortBy('peringkat')->first();
        $jumlahTersaring = $baris->count();

        $baris = match ($urutan) {
            'terbaik'  => $baris->sortBy('peringkat'),
            'terendah' => $baris->sortByDesc('peringkat'),
            'nama'     => $baris->sortBy(fn ($b) => mb_strtolower($b['alternatif']->nama)),
            default    => $baris,
        };

        if ($tampil !== 'semua') {
            $baris = $baris->take((int) $tampil);
        }

        return view('preferensi', [
            'alternatifs'     => $alternatifs,
            'baris'           => $baris->values(),
            'terbaik'         => $terbaik,
            'totalAlternatif' => Alternatif::count(),
            'jumlahTersaring' => $jumlahTersaring,
            'jumlahKategori'  => $jumlahKategori,
            'kategori'        => $kategori,
            'urutan'          => $urutan,
            'tampil'          => $tampil,
            'cari'            => $cari,
        ]);
    }
}
