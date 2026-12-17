<?php

namespace App\Services;

class BobotService
{
    public function __construct(private AhpService $ahp)
    {
    }

    /**
     * Menyalin bobot hasil AHP (dalam persen) ke kolom kriterias.bobot.
     * Dipanggil setelah perbandingan disimpan, dan setiap kali kriteria ditambah atau dihapus.
     */
    public function hitungUlang(): array
    {
        $hasil = $this->ahp->hitung();

        foreach ($hasil['kriterias'] as $i => $k) {
            $k->bobot = round($hasil['bobot'][$i] * 100, 8);
            $k->save();
        }

        return $hasil;
    }
}