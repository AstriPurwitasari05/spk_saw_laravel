<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

trait PunyaKode
{
    // Dipanggil otomatis oleh Eloquent pada setiap model yang memakai trait ini
    public static function bootPunyaKode(): void
    {
        static::saving(function ($model) {
            if (blank($model->kode)) {
                // Saat ubah data: pertahankan kode lama. Saat tambah data: buat kode baru.
                $model->kode = $model->getOriginal('kode') ?: $model->buatKodeBaru();
            }
        });
    }

    /**
     * Membuat kode baru dengan meneruskan pola kode terakhir.
     * Contoh: G1 -> G2, GI-09 -> GI-10. Bila belum ada pola, dipakai awalan bawaan model (A / C).
     */
    public function buatKodeBaru(): string
    {
        $awalan = $this->awalanKode();
        $angka  = 1;
        $lebar  = 1;

        $terakhir = static::query()
            ->whereNotNull('kode')
            ->where('kode', '!=', '')
            ->when($this->exists, fn ($q) => $q->where('id', '!=', $this->id))
            ->orderByDesc('id')
            ->value('kode');

        if ($terakhir && preg_match('/^(.*?)(\d+)$/', $terakhir, $m)) {
            $awalan = $m[1];
            $angka  = (int) $m[2] + 1;
            $lebar  = strlen($m[2]);
        }

        // Memastikan kode unik
        do {
            $kode = $awalan . str_pad((string) $angka, $lebar, '0', STR_PAD_LEFT);
            $ada  = static::where('kode', $kode)->exists();
            $angka++;
        } while ($ada);

        return $kode;
    }

    /**
     * Menyusun ulang seluruh kode berdasarkan urutan data (id), contoh: G1, G2, G3, ...
     */
    public static function susunUlangKode(string $awalan, int $mulai = 1, int $lebar = 1): void
    {
        $tabel = (new static)->getTable();

        DB::transaction(function () use ($tabel, $awalan, $mulai, $lebar) {
            $ids = DB::table($tabel)->orderBy('id')->pluck('id');

            // Tahap 1: kode sementara agar tidak bentrok dengan indeks unik
            foreach ($ids as $id) {
                DB::table($tabel)->where('id', $id)->update(['kode' => 'tmp_' . $id]);
            }

            // Tahap 2: kode final
            foreach ($ids->values() as $i => $id) {
                DB::table($tabel)->where('id', $id)->update([
                    'kode' => $awalan . str_pad((string) ($mulai + $i), $lebar, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    // Menampilkan angka di akhir kode sebagai subskrip. Contoh: A1 menjadi A₁
    public function getKodeTampilAttribute(): HtmlString
    {
        $kode = e($this->kode ?? '');

        if ($kode === '') {
            return new HtmlString('-');
        }

        return new HtmlString(preg_replace('/^([^\d]*)(\d+)$/', '$1<sub>$2</sub>', $kode));
    }
}