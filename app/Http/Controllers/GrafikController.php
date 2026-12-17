<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Services\SawService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GrafikController extends Controller
{
    public function index(Request $request, SawService $saw)
    {
        $filter = $request->validate([
            'kategori' => ['nullable', Rule::in(array_merge(['semua'], Alternatif::KATEGORI, ['Lainnya']))],
        ]);
        $kategori = $filter['kategori'] ?? 'semua';

        $hasil       = $saw->hitung();
        $alternatifs = $hasil['alternatifs'];
        $kriterias   = $hasil['kriterias'];
        $r           = $hasil['r'];
        $p           = $hasil['p'];

        $totalBobot = (float) $kriterias->sum('bobot');

        // Urutan alternatif berdasarkan nilai preferensi (tertinggi lebih dahulu)
        $urutanSemua = $alternatifs->sortByDesc(fn ($a) => $p[$a->id])->values();

        // Peringkat dihitung dari seluruh alternatif, sehingga tidak berubah saat grafik disaring
        $peringkat = [];
        foreach ($urutanSemua as $i => $a) {
            $peringkat[$a->id] = $i + 1;
        }

        $jumlahKategori = $alternatifs->countBy(fn ($a) => $a->kategori)->all();

        // Filter kategori gardu (GI, GIS, GITET, GISTET)
        $urutan = $kategori === 'semua'
            ? $urutanSemua
            : $urutanSemua->filter(fn ($a) => $a->kategori === $kategori)->values();

        // 1. Peringkat nilai preferensi
        $ranking = $urutan->map(fn ($a) => [
            'kode'      => $a->kode ?? '-',
            'nama'      => $a->nama,
            'nilai'     => round($p[$a->id], 4),
            'peringkat' => $peringkat[$a->id],
        ])->values();

        // 2. Komposisi bobot kriteria (%)
        $bobot = [
            'labels' => $kriterias->map(fn ($k) => ($k->kode ?? '-') . ' - ' . $k->nama)->values(),
            'data'   => $kriterias->map(
                fn ($k) => $totalBobot > 0 ? round($k->bobot / $totalBobot * 100, 2) : 0
            )->values(),
        ];

        // 3. Profil nilai ternormalisasi (radar)
        $radar = [
            'labels'   => $kriterias->map(fn ($k) => $k->kode ?? '-')->values(),
            'datasets' => $urutan->map(fn ($a) => [
                'label' => ($a->kode ?? '-') . ' - ' . $a->nama,
                'data'  => $kriterias->map(fn ($k) => round($r[$a->id][$k->id] ?? 0, 4))->values(),
            ])->values(),
        ];

        // 4. Kontribusi tiap kriteria terhadap nilai preferensi (w x r)
        $kontribusi = $kriterias->map(function ($k) use ($urutan, $r, $totalBobot) {
            $w = $totalBobot > 0 ? $k->bobot / $totalBobot : 0;

            return [
                'label' => ($k->kode ?? '-') . ' - ' . $k->nama,
                'data'  => $urutan->map(fn ($a) => round(($r[$a->id][$k->id] ?? 0) * $w, 4))->values(),
            ];
        })->values();

        $akhiranJudul    = $kategori === 'semua' ? '' : ' - Kategori ' . $kategori;
        $totalAlternatif = $alternatifs->count();

        return view('grafik.index', compact(
            'ranking', 'bobot', 'radar', 'kontribusi',
            'kategori', 'jumlahKategori', 'totalAlternatif', 'akhiranJudul'
        ));
    }
}