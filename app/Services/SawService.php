<?php

namespace App\Services;

use App\Models\Alternatif;
use App\Models\Kriteria;

class SawService
{
    public function hitung(): array
    {
        $kriterias   = Kriteria::orderBy('id')->get();
        $alternatifs = Alternatif::has('nilais')->with('nilais')->orderBy('id')->get();

        $x = [];
        $r = [];
        $p = [];

        // Matriks keputusan (X)
        foreach ($alternatifs as $a) {
            foreach ($kriterias as $k) {
                $x[$a->id][$k->id] = (float) ($a->nilais->firstWhere('kriteria_id', $k->id)?->nilai ?? 0);
            }
        }

        // Matriks ternormalisasi (R)
        foreach ($kriterias as $k) {
            $kolom = [];
            foreach ($alternatifs as $a) {
                $kolom[] = $x[$a->id][$k->id];
            }
            if (count($kolom) === 0) {
                continue;
            }

            $max     = max($kolom);
            $positif = array_filter($kolom, fn ($n) => $n > 0);
            $min     = count($positif) > 0 ? min($positif) : 0;

            foreach ($alternatifs as $a) {
                $v = $x[$a->id][$k->id];

                if ($k->atribut === 'biaya') {
                    $r[$a->id][$k->id] = $v > 0 ? $min / $v : 0;
                } else {
                    $r[$a->id][$k->id] = $max > 0 ? $v / $max : 0;
                }
            }
        }

        // Nilai preferensi (P) dengan bobot ternormalisasi (total bobot = 1)
        $totalBobot = (float) $kriterias->sum('bobot');

        foreach ($alternatifs as $a) {
            $nilai = 0;
            foreach ($kriterias as $k) {
                $w      = $totalBobot > 0 ? ((float) $k->bobot / $totalBobot) : 0;
                $nilai += ($r[$a->id][$k->id] ?? 0) * $w;
            }
            $p[$a->id] = $nilai;
        }

        return compact('alternatifs', 'kriterias', 'x', 'r', 'p');
    }
}