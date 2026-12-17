<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alternatifs', function (Blueprint $table) {
            $table->string('kode', 20)->nullable();
        });
        Schema::table('kriterias', function (Blueprint $table) {
            $table->string('kode', 20)->nullable();
        });

        // Mengisi kode untuk data yang sudah ada: A1, A2, ... dan C1, C2, ...
        foreach (DB::table('alternatifs')->orderBy('id')->get() as $i => $baris) {
            DB::table('alternatifs')->where('id', $baris->id)->update(['kode' => 'A' . ($i + 1)]);
        }
        foreach (DB::table('kriterias')->orderBy('id')->get() as $i => $baris) {
            DB::table('kriterias')->where('id', $baris->id)->update(['kode' => 'C' . ($i + 1)]);
        }

        Schema::table('alternatifs', function (Blueprint $table) {
            $table->unique('kode');
        });
        Schema::table('kriterias', function (Blueprint $table) {
            $table->unique('kode');
        });
    }

    public function down(): void
    {
        Schema::table('alternatifs', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });
        Schema::table('kriterias', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });
    }
};
