<?php

namespace Database\Seeders;

use App\Models\AhpPerbandingan;
use App\Models\Kriteria;
use App\Services\BobotService;
use Illuminate\Database\Seeder;

class AhpSeeder extends Seeder
{
    public function run(): void
    {
        $ids = Kriteria::orderBy('id')->pluck('id')->all();

        if (count($ids) !== 7) {
            $this->command?->warn('Seeder ini untuk 7 kriteria (C1 sampai C7). Isi perbandingan melalui menu Bobot.');

            return;
        }

        // [indeks A, indeks B, lebih penting (a atau b), nilai Saaty]. Indeks 0 = C1, 1 = C2, dan seterusnya.
        $data = [
            [0, 1, 'b', 3], [0, 2, 'a', 3], [0, 3, 'b', 7], [0, 4, null, 1], [0, 5, 'a', 3], [0, 6, 'b', 5],
            [1, 2, 'a', 5], [1, 3, 'b', 5], [1, 4, 'a', 3], [1, 5, 'a', 5], [1, 6, 'b', 3],
            [2, 3, 'b', 9], [2, 4, 'b', 3], [2, 5, null, 1], [2, 6, 'b', 7],
            [3, 4, 'a', 7], [3, 5, 'a', 9], [3, 6, 'a', 3],
            [4, 5, 'a', 3], [4, 6, 'b', 5],
            [5, 6, 'b', 7],
        ];

        AhpPerbandingan::whereIn('kriteria_a_id', $ids)->delete();

        foreach ($data as [$a, $b, $lebih, $skala]) {
            AhpPerbandingan::create([
                'kriteria_a_id' => $ids[$a],
                'kriteria_b_id' => $ids[$b],
                'skala'         => $skala,
                'lebih_penting' => $lebih,
            ]);
        }

        app(BobotService::class)->hitungUlang();
    }
}