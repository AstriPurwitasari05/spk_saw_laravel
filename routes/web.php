<?php

use App\Http\Controllers\AlternatifController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BobotController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KonversiController;
use App\Http\Controllers\KriteriaController;
use App\Http\Controllers\MatriksController;
use App\Http\Controllers\PreferensiController;
use App\Http\Controllers\GrafikController;
use App\Http\Controllers\AkunController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/grafik', [GrafikController::class, 'index'])->name('grafik');
    Route::get('/akun', [AkunController::class, 'edit'])->name('akun.edit');
    Route::put('/akun', [AkunController::class, 'update'])->name('akun.update');

    Route::prefix('alternatif')->name('alternatif.')->controller(AlternatifController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{alternatif}/edit', 'edit')->name('edit');
        Route::put('/{alternatif}', 'update')->name('update');
        Route::delete('/{alternatif}', 'destroy')->name('destroy');
        Route::post('/susun-kode', 'susunKode')->name('susun');
        Route::post('/hapus-terpilih', 'hapusTerpilih')->name('hapus-terpilih');
        Route::post('/hapus-semua', 'hapusSemua')->name('hapus-semua');
    });

    Route::prefix('kriteria')->name('kriteria.')->controller(KriteriaController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{kriteria}/edit', 'edit')->name('edit');
        Route::put('/{kriteria}', 'update')->name('update');
        Route::delete('/{kriteria}', 'destroy')->name('destroy');
        Route::post('/susun-kode', 'susunKode')->name('susun');
    });

    Route::get('/bobot', [BobotController::class, 'index'])->name('bobot.index');
    Route::post('/bobot', [BobotController::class, 'store'])->name('bobot.store');

    Route::prefix('konversi')->name('konversi.')->controller(KonversiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{konversi}/edit', 'edit')->name('edit');
        Route::put('/{konversi}', 'update')->name('update');
        Route::delete('/{konversi}', 'destroy')->name('destroy');
    });

    Route::prefix('matriks')->name('matriks.')->controller(MatriksController::class)->group(function () {
        Route::get('/keputusan', 'keputusan')->name('keputusan');
        Route::get('/keputusan/isi', 'create')->name('create');
        Route::post('/keputusan', 'store')->name('store');
        Route::delete('/keputusan/{alternatif}', 'destroy')->name('destroy');
        Route::get('/ternormalisasi', 'ternormalisasi')->name('ternormalisasi');
        Route::get('/impor', 'impor')->name('impor');
        Route::post('/impor', 'prosesImpor')->name('impor.proses');
        Route::get('/impor/templat', 'templat')->name('impor.templat');
    });

    Route::get('/nilai-preferensi', [PreferensiController::class, 'index'])->name('preferensi');
});