<?php

namespace App\Models;

use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;

class Kriteria extends Model
{
    use PunyaKode;

    protected $table = 'kriterias';

    protected $fillable = ['kode', 'nama', 'bobot', 'atribut', 'nilai_d'];

    protected $casts = [
        'bobot'   => 'float',
        'nilai_d' => 'integer',
    ];

    protected function awalanKode(): string
    {
        return 'C';
    }

    public function nilais()
    {
        return $this->hasMany(Nilai::class, 'kriteria_id');
    }

    public function konversis()
    {
        return $this->hasMany(Konversi::class, 'kriteria_id')->orderBy('skor')->orderBy('id');
    }

    // angka (langsung sebagai skor) | kategori | rentang
    public function jenisInput(): string
    {
        return $this->konversis->first()?->tipe ?? 'angka';
    }

    /**
     * Mengubah input pengguna menjadi skor.
     * Mengembalikan ['skor' => ..., 'data_asli' => ...] atau null bila tidak valid.
     */
    public function konversiSkor($input): ?array
    {
        $jenis = $this->jenisInput();

        if ($jenis === 'kategori') {
            $baris = $this->konversis->firstWhere('id', (int) $input);

            return $baris ? ['skor' => $baris->skor, 'data_asli' => $baris->label] : null;
        }

        if (! is_numeric($input)) {
            return null;
        }
        $v = (float) $input;

        if ($jenis === 'rentang') {
            foreach ($this->konversis as $baris) {
                $bawahOk = $baris->batas_bawah === null || $v >= $baris->batas_bawah;
                $atasOk  = $baris->batas_atas === null || $v <= $baris->batas_atas;

                if ($bawahOk && $atasOk) {
                    return ['skor' => $baris->skor, 'data_asli' => (string) $input];
                }
            }

            return null;
        }

        return ['skor' => $v, 'data_asli' => null];
    }

    public function konversiDariTeks(string $teks): ?array
    {
        if ($this->jenisInput() === 'kategori') {
            $cari  = mb_strtolower(trim($teks));
            $baris = $this->konversis->first(
                fn ($b) => mb_strtolower(trim((string) $b->label)) === $cari
            );

            return $baris ? ['skor' => $baris->skor, 'data_asli' => $baris->label] : null;
        }

        return $this->konversiSkor($teks);
    }
}