<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bobot diberi nilai bawaan agar kriteria baru dapat disimpan tanpa input bobot
        Schema::table('kriterias', function (Blueprint $table) {
            $table->decimal('bobot', 10, 4)->default(0)->change();
        });

        Schema::table('kriterias', function (Blueprint $table) {
            $table->unsignedInteger('nilai_d')->default(0);
        });

        Schema::table('nilais', function (Blueprint $table) {
            $table->string('data_asli')->nullable();
        });

        Schema::create('konversis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kriteria_id')->constrained('kriterias')->cascadeOnDelete();
            $table->string('tipe'); // kategori | rentang
            $table->string('label')->nullable();
            $table->decimal('batas_bawah', 20, 2)->nullable();
            $table->decimal('batas_atas', 20, 2)->nullable();
            $table->decimal('skor', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konversis');

        Schema::table('nilais', function (Blueprint $table) {
            $table->dropColumn('data_asli');
        });

        Schema::table('kriterias', function (Blueprint $table) {
            $table->dropColumn('nilai_d');
        });
    }
};