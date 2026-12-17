@extends('layouts.app')

@section('title', 'Home')

@section('content')
<h1 class="judul-utama">
    Sistem Pendukung Keputusan Pemilihan Trafo Daya pada Gardu Induk Menggunakan Metode AHP-TOPSIS
    di Unit Induk Transmisi Jawa Bagian Barat (UIT JBB)
</h1>
<hr>
<h3 class="judul-utama mb-3">Selamat Datang {{ Auth::user()->username }} !</h3>

<div class="card box mb-4">
    <div class="card-header box-header">Metode Simple Additive Weighting (SAW)</div>
    <div class="card-body">
        <p class="text-justify">
            Simple Additive Weighting (SAW) dikenal pula sebagai metode penjumlahan terbobot. Konsep dasarnya adalah
            mencari jumlah terbobot dari rating kinerja setiap alternatif pada seluruh kriteria. Metode ini dinilai
            sederhana dan mudah dipahami karena fungsi linear aditif dapat mewakili preferensi pengambil keputusan.
            Agar seluruh kriteria dapat diperbandingkan, matriks keputusan terlebih dahulu dinormalisasi ke skala yang sama.
        </p>

        <h6 class="fw-bold mt-4">Langkah Penyelesaian</h6>
        <ol>
            <li>
                <strong>Menentukan kriteria dan bobot.</strong> Kriteria (C<sub>j</sub>) dan atributnya (benefit atau cost)
                ditentukan pada menu <em>Data &rarr; Kriteria</em>. Bobot (w<sub>j</sub>) dihitung pada menu <em>Data &rarr; Bobot</em>.
            </li>
            <li>
                <strong>Menentukan rating kecocokan.</strong> Setiap alternatif (A<sub>i</sub>), yaitu unit gardu, dinilai pada
                setiap kriteria sehingga terbentuk matriks keputusan (X). Data asli diubah menjadi skor melalui menu
                <em>Data &rarr; Konversi Skor</em>.
            </li>
            <li>
                <strong>Normalisasi matriks.</strong> Matriks X dinormalisasi sesuai atribut kriteria sehingga diperoleh
                matriks ternormalisasi (R).
            </li>
            <li>
                <strong>Menghitung nilai preferensi.</strong> Matriks R dikalikan dengan vektor bobot (W), lalu dijumlahkan
                untuk setiap alternatif. Nilai terbesar menunjukkan alternatif terbaik.
            </li>
        </ol>

        <h6 class="fw-bold mt-4">Rumus</h6>
        <div class="rumus">
            <strong>Atribut keuntungan (Benefit, nilai terbesar terbaik):</strong><br>
            r<sub>ij</sub> = x<sub>ij</sub> &divide; Max(x<sub>ij</sub>)
        </div>
        <div class="rumus">
            <strong>Atribut biaya (Cost, nilai terkecil terbaik):</strong><br>
            r<sub>ij</sub> = Min(x<sub>ij</sub>) &divide; x<sub>ij</sub>
        </div>
        <div class="rumus">
            <strong>Nilai preferensi:</strong><br>
            V<sub>i</sub> = &Sigma; (w<sub>j</sub> &times; r<sub>ij</sub>)
        </div>

        <p class="small text-muted mb-0 mt-3">
            Keterangan: x<sub>ij</sub> adalah nilai alternatif ke-i pada kriteria ke-j; r<sub>ij</sub> adalah nilai ternormalisasi;
            w<sub>j</sub> adalah bobot kriteria ke-j; V<sub>i</sub> adalah nilai preferensi alternatif ke-i.
        </p>
    </div>
</div>
@endsection