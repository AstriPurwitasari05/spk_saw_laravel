<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ahp_perbandingans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kriteria_a_id')->constrained('kriterias')->cascadeOnDelete();
            $table->foreignId('kriteria_b_id')->constrained('kriterias')->cascadeOnDelete();
            $table->unsignedTinyInteger('skala')->default(1);   // nilai Saaty 1 sampai 9
            $table->string('lebih_penting', 1)->nullable();      // a = kriteria A, b = kriteria B, null = sama penting
            $table->timestamps();

            $table->unique(['kriteria_a_id', 'kriteria_b_id']);
        });

        // Bobot AHP disimpan dalam persen dengan ketelitian lebih panjang agar sama dengan hasil hitung
        Schema::table('kriterias', function (Blueprint $table) {
            $table->decimal('bobot', 12, 8)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ahp_perbandingans');

        Schema::table('kriterias', function (Blueprint $table) {
            $table->decimal('bobot', 10, 4)->default(0)->change();
        });
    }
};