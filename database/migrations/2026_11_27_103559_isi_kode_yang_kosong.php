<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->isiKodeKosong('alternatifs', 'A');
        $this->isiKodeKosong('kriterias', 'C');
    }

    public function down(): void
    {
        // Tidak ada yang perlu dibatalkan
    }

    private function isiKodeKosong(string $tabel, string $awalan): void
    {
        // Kode yang sudah dipakai tidak akan ditimpa maupun diduplikasi
        $dipakai = DB::table($tabel)
            ->whereNotNull('kode')
            ->where('kode', '!=', '')
            ->pluck('kode')
            ->all();

        $kosong = DB::table($tabel)
            ->where(function ($q) {
                $q->whereNull('kode')->orWhere('kode', '');
            })
            ->orderBy('id')
            ->get();

        $n = 1;
        foreach ($kosong as $baris) {
            while (in_array($awalan . $n, $dipakai, true)) {
                $n++;
            }
            DB::table($tabel)->where('id', $baris->id)->update(['kode' => $awalan . $n]);
            $dipakai[] = $awalan . $n;
        }
    }
};