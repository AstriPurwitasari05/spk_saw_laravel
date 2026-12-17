<?php

namespace Database\Seeders;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Nilai;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Kelompok 5', 'username' => 'kelompok_5', 'password' => 'josjis5370']);

        $univ = [
            'GI Ancol',
            'GIS Senayan',
            'Gistet Gandul',
            'Gitet Bekasi',
        ];
        $alt = [];
        foreach ($univ as $nama) {
            $alt[] = Alternatif::create(['nama' => $nama]);
        }

        $krit = [
            Kriteria::create(['nama' => 'Jarak',      'bobot' => 4, 'atribut' => 'biaya']),
            Kriteria::create(['nama' => 'Prestasi',   'bobot' => 3, 'atribut' => 'keuntungan']),
            Kriteria::create(['nama' => 'Akreditasi', 'bobot' => 3, 'atribut' => 'keuntungan']),
            Kriteria::create(['nama' => 'Lingkungan', 'bobot' => 2, 'atribut' => 'keuntungan']),
        ];

        $matriks = [
            [3, 2, 3, 2],
            [5, 3, 2, 2],
            [1, 3, 3, 1],
            [4, 4, 2, 1],
        ];

        foreach ($matriks as $i => $baris) {
            foreach ($baris as $j => $nilai) {
                Nilai::create([
                    'alternatif_id' => $alt[$i]->id,
                    'kriteria_id'   => $krit[$j]->id,
                    'nilai'         => $nilai,
                ]);
            }
        }
    }
}