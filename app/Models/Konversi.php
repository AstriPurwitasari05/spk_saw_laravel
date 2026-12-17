<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Konversi extends Model
{
    protected $table = 'konversis';

    protected $fillable = ['kriteria_id', 'tipe', 'label', 'batas_bawah', 'batas_atas', 'skor'];

    protected $casts = [
        'batas_bawah' => 'float',
        'batas_atas'  => 'float',
        'skor'        => 'float',
    ];

    public function kriteria()
    {
        return $this->belongsTo(Kriteria::class, 'kriteria_id');
    }

    // Teks yang ditampilkan pada kolom "Nilai pada data"
    public function getTampilAttribute(): string
    {
        if ($this->tipe === 'kategori' || filled($this->label)) {
            return (string) $this->label;
        }

        $f = fn ($n) => number_format($n, 0, ',', '.');

        if ($this->batas_bawah === null) {
            return '≤ ' . $f($this->batas_atas);
        }
        if ($this->batas_atas === null) {
            return '≥ ' . $f($this->batas_bawah);
        }

        return $f($this->batas_bawah) . ' - ' . $f($this->batas_atas);
    }
}