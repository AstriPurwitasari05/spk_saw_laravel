<?php

namespace Database\Seeders;

use App\Models\Konversi;
use App\Models\Kriteria;
use App\Services\BobotService;
use Illuminate\Database\Seeder;

class KonversiSeeder extends Seeder
{
    public function run(): void
    {
        // Nilai d dari kelompok (kata kunci nama kriteria => d)
        $nilaiD = [
            'Teg Operasi'  => 2,
            'MegaVolt'     => 3,
            'Kondisi'      => 0,
            'Biaya'        => 8,
            'Ketersediaan' => 2,
            'Usia'         => 0,
            'Pemetaan'     => 5,
        ];
        foreach ($nilaiD as $kunci => $d) {
            Kriteria::where('nama', 'like', "%{$kunci}%")->update(['nilai_d' => $d]);
        }
        app(BobotService::class)->hitungUlang();

        // Konversi bertipe kategori
        $kategori = [
            'Pemetaan' => [
                'Siap dimanfaatkan' => 5, 'Sudah ada rencana' => 4, 'Assesmen ulang' => 3,
                'Proses hapus' => 2, 'Usulan hapus' => 1,
            ],
            'Kondisi' => [
                'Baik Part Komplit' => 4, 'Baik Part Sebagian' => 3, 'Rusak' => 2, 'Hapus' => 1,
            ],
            'Ketersediaan' => [
                'Ada' => 1, 'Sebagian ada' => 2, 'Tidak ada' => 3,
            ],
            'Teg Operasi' => [
                '150/70' => 1, '150/22' => 2, '150/20' => 3, '70/20' => 4, '500/150' => 5,
            ],
        ];

        foreach ($kategori as $kunci => $daftar) {
            $k = Kriteria::where('nama', 'like', "%{$kunci}%")->first();
            if (! $k) {
                continue;
            }
            Konversi::where('kriteria_id', $k->id)->delete();
            foreach ($daftar as $label => $skor) {
                Konversi::create([
                    'kriteria_id' => $k->id, 'tipe' => 'kategori', 'label' => $label, 'skor' => $skor,
                ]);
            }
        }

        // Konversi bertipe rentang: Biaya Nilai Perolehan (Rp)
        $biaya = Kriteria::where('nama', 'like', '%Biaya%')->first();
        if ($biaya) {
            Konversi::where('kriteria_id', $biaya->id)->delete();

            $m = 1000000000;
            $rentang = [
                [null, 999999999, 1, '< 999.999.999'],
                [1 * $m, 2 * $m - 1, 2, null],
                [2 * $m, 3 * $m - 1, 3, null],
                [3 * $m, 4 * $m - 1, 4, null],
                [4 * $m, 5 * $m - 1, 5, null],
                [5 * $m, 6 * $m - 1, 6, null],
                [6 * $m, 7 * $m - 1, 7, null],
                [7 * $m, 8 * $m - 1, 8, null],
                [8 * $m, 9 * $m - 1, 9, null],
                [9 * $m, 10 * $m, 10, null],
                [10 * $m, null, 11, '> 10.000.000.000'],
            ];

            foreach ($rentang as [$bawah, $atas, $skor, $label]) {
                Konversi::create([
                    'kriteria_id' => $biaya->id, 'tipe' => 'rentang', 'label' => $label,
                    'batas_bawah' => $bawah, 'batas_atas' => $atas, 'skor' => $skor,
                ]);
            }
        }
    }
}