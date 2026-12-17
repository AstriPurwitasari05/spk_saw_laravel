<?php

namespace App\Services;

use App\Models\AhpPerbandingan;
use App\Models\Kriteria;

class AhpService
{
    // Skala kepentingan Saaty
    public const SKALA = [
        9 => 'mutlak lebih penting',
        8 => 'antara sangat dan mutlak lebih penting',
        7 => 'sangat lebih penting',
        6 => 'antara lebih dan sangat lebih penting',
        5 => 'lebih penting',
        4 => 'antara sedikit dan lebih penting',
        3 => 'sedikit lebih penting',
        2 => 'antara sama dan sedikit lebih penting',
    ];

    // Random Index (RI) Saaty untuk jumlah kriteria n = 1 sampai 15
    public const RI = [
        1 => 0.00, 2 => 0.00, 3 => 0.58, 4 => 0.90, 5 => 1.12,
        6 => 1.24, 7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49,
        11 => 1.51, 12 => 1.48, 13 => 1.56, 14 => 1.57, 15 => 1.59,
    ];

    public const BATAS_CR = 0.1;

    /**
     * Menghitung bobot AHP dari perbandingan berpasangan yang tersimpan.
     * Pasangan yang belum diisi dianggap sama penting (nilai 1).
     */
    public function hitung(): array
    {
        $kriterias = Kriteria::orderBy('id')->get()->values();
        $n         = $kriterias->count();
        $ids       = $kriterias->pluck('id')->all();

        $simpan = [];
        foreach (AhpPerbandingan::all() as $p) {
            $simpan[$p->kriteria_a_id][$p->kriteria_b_id] = $p;
        }

        // Langkah 1: matriks perbandingan berpasangan
        $matriks  = array_fill(0, $n, array_fill(0, $n, 1.0));
        $pasangan = [];

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $p      = $simpan[$ids[$i]][$ids[$j]] ?? null;
                $skala  = $p ? max(1, min(9, (int) $p->skala)) : 1;
                $lebih  = ($p && $skala > 1 && in_array($p->lebih_penting, ['a', 'b'], true)) ? $p->lebih_penting : null;

                if ($lebih === null) {
                    $skala = 1;
                } elseif ($lebih === 'a') {
                    $matriks[$i][$j] = (float) $skala;
                    $matriks[$j][$i] = 1 / $skala;
                } else {
                    $matriks[$i][$j] = 1 / $skala;
                    $matriks[$j][$i] = (float) $skala;
                }

                $pasangan[] = [
                    'a'       => $kriterias[$i],
                    'b'       => $kriterias[$j],
                    'skala'   => $skala,
                    'lebih'   => $lebih,
                    'pilihan' => $lebih ? $lebih . ':' . $skala : 'sama',
                ];
            }
        }

        // Langkah 2: jumlah kolom, normalisasi, dan bobot (rata-rata baris)
        $jumlahKolom = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            for ($i = 0; $i < $n; $i++) {
                $jumlahKolom[$j] += $matriks[$i][$j];
            }
        }

        $normal = array_fill(0, $n, array_fill(0, $n, 0.0));
        $bobot  = array_fill(0, $n, 0.0);

        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $normal[$i][$j] = $jumlahKolom[$j] > 0 ? $matriks[$i][$j] / $jumlahKolom[$j] : 0;
                $bobot[$i]     += $normal[$i][$j];
            }
            $bobot[$i] = $n > 0 ? $bobot[$i] / $n : 0;
        }

        // Langkah 3: uji konsistensi
        $aw      = array_fill(0, $n, 0.0);
        $lambdaI = array_fill(0, $n, 0.0);

        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $aw[$i] += $matriks[$i][$j] * $bobot[$j];
            }
            $lambdaI[$i] = $bobot[$i] > 0 ? $aw[$i] / $bobot[$i] : 0;
        }

        $lambdaMax = $n > 0 ? array_sum($lambdaI) / $n : 0;
        $ci        = $n > 1 ? max(0.0, ($lambdaMax - $n) / ($n - 1)) : 0.0;
        $ri        = $n > 0 ? (self::RI[min($n, 15)] ?? 0.0) : 0.0;
        $cr        = $ri > 0 ? $ci / $ri : 0.0;

        // Peringkat bobot (nilai yang sama mendapat peringkat yang sama)
        $peringkat = [];
        for ($i = 0; $i < $n; $i++) {
            $lebihBesar = 0;
            for ($j = 0; $j < $n; $j++) {
                if ($bobot[$j] - $bobot[$i] > 1e-9) {
                    $lebihBesar++;
                }
            }
            $peringkat[$i] = $lebihBesar + 1;
        }

        return [
            'kriterias'   => $kriterias,
            'n'           => $n,
            'matriks'     => $matriks,
            'jumlahKolom' => $jumlahKolom,
            'normal'      => $normal,
            'bobot'       => $bobot,
            'aw'          => $aw,
            'lambdaI'     => $lambdaI,
            'lambdaMax'   => $lambdaMax,
            'ci'          => $ci,
            'ri'          => $ri,
            'cr'          => $cr,
            'konsisten'   => $cr <= self::BATAS_CR + 1e-9,
            'peringkat'   => $peringkat,
            'pasangan'    => $pasangan,
        ];
    }
}