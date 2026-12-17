<?php

namespace App\Models;

use App\Models\Concerns\PunyaKode;
use Illuminate\Database\Eloquent\Model;

class Alternatif extends Model
{
    use PunyaKode;

    protected $table = 'alternatifs';

    protected $fillable = ['kode', 'nama'];

    /** Kategori gardu menurut awalan nama unit, dipakai pada filter Grafik dan Nilai Preferensi */
    public const KATEGORI = ['GI', 'GIS', 'GITET', 'GISTET'];

    /**
     * Menentukan kategori dari kata pertama pada nama unit gardu.
     * Contoh: "GIS 150KV BUDIKEMULIAAN" menjadi GIS, "GI ANCOL" menjadi GI.
     * Nama tanpa awalan yang dikenal dimasukkan ke 'Lainnya'.
     */
    public static function kategoriDariNama(?string $nama): string
    {
        if (preg_match('/^\s*(GISTET|GITET|GIS|GI)(?![A-Za-z0-9])/i', (string) $nama, $cocok)) {
            return strtoupper($cocok[1]);
        }

        return 'Lainnya';
    }

    public function getKategoriAttribute(): string
    {
        return self::kategoriDariNama($this->nama);
    }

    protected function awalanKode(): string
    {
        return 'A';
    }

    public function nilais()
    {
        return $this->hasMany(Nilai::class, 'alternatif_id');
    }
}