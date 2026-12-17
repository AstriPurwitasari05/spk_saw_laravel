<?php

namespace App\Services;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Nilai;
use Illuminate\Support\Facades\DB;

class ImporMatriksService
{
    // Baris yang kolom pertamanya berisi kata berikut dianggap judul dan dilewati
    private const KATA_PENANDA = ['bobot', 'gardu induk', 'alternatif', 'kode', 'no', 'nama', 'unit gardu', 'kriteria', 'vendor'];

    /**
     * @param string    $mode     skor = nilai langsung berupa skor | asli = dikonversi memakai tabel Konversi Skor
     * @param bool|null $adaNama  true = kolom kedua berisi nama | false = langsung nilai | null = deteksi otomatis
     * @param bool      $buatBaru true bila alternatif yang belum ada boleh dibuat otomatis
     * @param bool      $lewati   true = sel yang tidak dikenali dikosongkan, false = impor dibatalkan
     */
    public function proses(string $teks, string $mode, ?bool $adaNama, bool $buatBaru, bool $lewati = false): array
    {
        $teks      = $this->bersihkan($teks);
        $pemisah   = $this->deteksiPemisah($teks);
        $kriterias = Kriteria::with('konversis')->orderBy('id')->get();
        $jumlah    = $kriterias->count();

        if ($jumlah === 0) {
            return $this->hasil(['Data kriteria masih kosong. Isi data kriteria terlebih dahulu.']);
        }

        $semua = $this->bacaBaris($teks, $pemisah);

        if ($adaNama === null) {
            $adaNama = $this->deteksiKolomNama($semua, $jumlah);
        }

        $geser     = $adaNama ? 2 : 1; // posisi kolom nilai pertama
        $baris     = [];
        $galat     = [];
        $perkiraan = [];
        $dilewati  = [];
        $pertama   = true;

        // Tahap 1: membaca dan memeriksa seluruh baris
        foreach ($semua as [$nomor, $sel]) {
            if (implode('', $sel) === '') {
                continue;
            }

            $kode  = $sel[0];
            $kunci = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $kode)));

            if (in_array($kunci, self::KATA_PENANDA, true)) {
                $pertama = false;
                continue;
            }

            // Baris pertama tanpa angka sama sekali dianggap judul kolom
            if ($pertama) {
                $pertama = false;

                if ($mode === 'skor') {
                    $adaAngka = false;
                    foreach (array_slice($sel, $geser, $jumlah) as $v) {
                        if ($this->parseAngka($v, $pemisah) !== null) {
                            $adaAngka = true;
                            break;
                        }
                    }
                    if (! $adaAngka) {
                        continue;
                    }
                }
            }

            if ($kode === '') {
                $galat[] = "Baris {$nomor}: kolom kode/nama alternatif kosong.";
                continue;
            }

            if (count($sel) < $geser + $jumlah) {
                $galat[] = "Baris {$nomor}: jumlah kolom kurang (ditemukan " . count($sel) . ', dibutuhkan ' . ($geser + $jumlah) . ').';
                continue;
            }

            $nama       = $adaNama ? ($sel[1] ?? '') : '';
            $galatBaris = [];

            if (! $buatBaru && ! $this->cariAlternatif($kode, $nama)) {
                $galatBaris[] = "Baris {$nomor}: alternatif \"{$kode}\" belum ada. "
                    . 'Ubah pilihan "Alternatif yang belum ada" menjadi "Buat otomatis".';
            }

            $nilai = [];
            foreach ($kriterias as $j => $k) {
                $isi   = $sel[$geser + $j];
                $label = $k->kode ?? ('C' . ($j + 1));
                $hasil = $this->ubahNilai($k, $isi, $mode, $pemisah);

                if ($hasil === null) {
                    if ($lewati) {
                        $dilewati[] = "Baris {$nomor}: nilai {$label} (\"{$isi}\") tidak dikenali, sel dikosongkan.";
                        continue;
                    }

                    $galatBaris[] = "Baris {$nomor}: nilai {$label} (\"{$isi}\") tidak valid"
                        . ($mode === 'asli' ? $this->petunjukLabel($k) : '.');
                    continue;
                }

                if (! empty($hasil['perkiraan'])) {
                    $kunciP = $k->id . '|' . $isi;
                    $perkiraan[$kunciP] ??= [
                        'teks' => $isi, 'kriteria' => $label,
                        'label' => $hasil['data_asli'], 'skor' => $hasil['skor'], 'n' => 0,
                    ];
                    $perkiraan[$kunciP]['n']++;
                }

                $nilai[$k->id] = $hasil;
            }

            if (! empty($galatBaris)) {
                $galat = array_merge($galat, $galatBaris);
                continue;
            }

            $baris[] = ['nomor' => $nomor, 'kode' => $kode, 'nama' => $nama, 'nilai' => $nilai];
        }

        // Kode adalah identitas alternatif, sehingga tidak boleh ganda di dalam berkas
        $posisiKode = [];
        $namaGanda  = [];
        $kelompok   = [];

        foreach ($baris as $b) {
            $kunciKode = mb_strtolower($b['kode']);

            if (isset($posisiKode[$kunciKode])) {
                $galat[] = "Baris {$b['nomor']}: kode \"{$b['kode']}\" sama dengan kode pada baris {$posisiKode[$kunciKode]}. Kode harus unik.";
            } else {
                $posisiKode[$kunciKode] = $b['nomor'];
            }

            if ($b['nama'] !== '') {
                $kelompok[mb_strtolower($b['nama'])][] = $b['kode'];
            }
        }

        // Nama yang sama dengan kode berbeda tetap disimpan sebagai alternatif terpisah (hanya diberi catatan)
        foreach ($kelompok as $kodeKode) {
            if (count($kodeKode) > 1) {
                $contoh = collect($baris)->firstWhere('kode', $kodeKode[0]);
                $namaGanda[] = ($contoh['nama'] ?? '') . ': ' . implode(', ', $kodeKode);
            }
        }

        if (empty($baris) && empty($galat)) {
            $galat[] = 'Tidak ada baris data yang dapat dibaca. Periksa format data dan urutan kolom.';
        }

        if (! empty($galat)) {
            return $this->hasil($this->batasi($galat));
        }

        // Tahap 2: menyimpan (semua atau tidak sama sekali)
        $baru       = 0;
        $diperbarui = 0;
        $tanpaNama  = 0;

        DB::transaction(function () use ($baris, &$baru, &$diperbarui, &$tanpaNama) {
            foreach ($baris as $b) {
                $alt = $this->cariAlternatif($b['kode'], $b['nama']);

                if (! $alt) {
                    $alt = $this->buatAlternatif($b['kode'], $b['nama']);
                    $baru++;

                    if ($b['nama'] === '') {
                        $tanpaNama++;
                    }
                } else {
                    $diperbarui++;

                    if ($b['nama'] !== '' && $alt->nama === $alt->kode) {
                        // Nama sementara (sama dengan kode) diganti nama asli dari data impor
                        $alt->update(['nama' => $b['nama']]);
                    }
                }

                foreach ($b['nilai'] as $kriteriaId => $h) {
                    Nilai::updateOrCreate(
                        ['alternatif_id' => $alt->id, 'kriteria_id' => $kriteriaId],
                        ['nilai' => $h['skor'], 'data_asli' => $h['data_asli']]
                    );
                }
            }
        });

        $catatan = collect($perkiraan)->map(
            fn ($p) => "{$p['kriteria']}: \"{$p['teks']}\" dicocokkan dengan \"{$p['label']}\" (skor {$p['skor']}), {$p['n']} baris."
        )->values()->all();

        return $this->hasil([], count($baris), $baru, $catatan, $tanpaNama, $this->batasi($dilewati), $diperbarui, $namaGanda);
    }

    private function hasil(
        array $galat,
        int $baris = 0,
        int $baru = 0,
        array $perkiraan = [],
        int $tanpaNama = 0,
        array $dilewati = [],
        int $diperbarui = 0,
        array $namaGanda = []
    ): array {
        return [
            'galat'      => $galat,
            'baris'      => $baris,
            'baru'       => $baru,
            'diperbarui' => $diperbarui,
            'perkiraan'  => $perkiraan,
            'tanpaNama'  => $tanpaNama,
            'dilewati'   => $dilewati,
            'namaGanda'  => $namaGanda,
        ];
    }

    private function batasi(array $galat): array
    {
        if (count($galat) > 30) {
            $sisa    = count($galat) - 30;
            $galat   = array_slice($galat, 0, 30);
            $galat[] = "... dan {$sisa} catatan lainnya.";
        }

        return $galat;
    }

    // Menampilkan label yang tersedia agar mudah mencari penyebab ketidakcocokan
    private function petunjukLabel(Kriteria $k): string
    {
        $jenis = $k->jenisInput();

        if ($jenis === 'kategori') {
            return ' atau tidak ada pada tabel Konversi Skor. Label yang tersedia: '
                . $k->konversis->pluck('label')->implode(', ') . '.';
        }

        if ($jenis === 'rentang') {
            return ' atau berada di luar rentang pada tabel Konversi Skor.';
        }

        return '.';
    }

    private function ubahNilai(Kriteria $k, string $isi, string $mode, string $pemisah): ?array
    {
        if ($isi === '') {
            return null;
        }

        if ($mode === 'skor') {
            $angka = $this->parseAngka($isi, $pemisah);

            return ($angka === null || $angka < 0) ? null : ['skor' => $angka, 'data_asli' => null];
        }

        // Mode data asli, tipe kategori: dicocokkan dengan teks label
        if ($k->jenisInput() === 'kategori') {
            return $this->cocokkanKategori($k, $isi);
        }

        // Mode data asli, tipe rentang atau angka langsung
        $angka = $this->parseAngka($isi, $pemisah);

        return $angka === null ? null : $k->konversiSkor($angka);
    }

    /**
     * Mencocokkan teks dengan label kategori melalui tiga tahap:
     * 1) cocok persis, 2) teks memuat label secara utuh (label terpanjang diutamakan),
     * 3) mirip minimal 85% (untuk salah ketik).
     */
    private function cocokkanKategori(Kriteria $k, string $teks): ?array
    {
        $cari = $this->rapikan($teks);

        if ($cari === '') {
            return null;
        }

        $daftar = [];
        foreach ($k->konversis as $b) {
            $daftar[] = [$b, $this->rapikan((string) $b->label)];
        }

        // 1. Cocok persis
        foreach ($daftar as [$b, $label]) {
            if ($label !== '' && $label === $cari) {
                return ['skor' => $b->skor, 'data_asli' => $b->label, 'perkiraan' => false];
            }
        }

        // 2. Teks memuat label secara utuh
        $terbaik = null;
        $panjang = 0;

        foreach ($daftar as [$b, $label]) {
            if ($label !== '' && str_contains(' ' . $cari . ' ', ' ' . $label . ' ') && mb_strlen($label) > $panjang) {
                $terbaik = $b;
                $panjang = mb_strlen($label);
            }
        }

        if ($terbaik) {
            return ['skor' => $terbaik->skor, 'data_asli' => $terbaik->label, 'perkiraan' => true];
        }

        // 3. Mirip (salah ketik)
        $persenTerbaik = 0;

        foreach ($daftar as [$b, $label]) {
            if ($label === '') {
                continue;
            }

            similar_text($label, $cari, $persen);

            if ($persen >= 85 && $persen > $persenTerbaik) {
                $terbaik       = $b;
                $persenTerbaik = $persen;
            }
        }

        return $terbaik
            ? ['skor' => $terbaik->skor, 'data_asli' => $terbaik->label, 'perkiraan' => true]
            : null;
    }

    private function rapikan(string $teks): string
    {
        $teks = mb_strtolower($teks);
        $teks = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $teks);

        return trim((string) $teks);
    }

    /**
     * Membaca teks CSV/TSV per record. Sel yang memuat baris baru di dalam tanda kutip
     * (misalnya judul kolom hasil Alt+Enter) tetap terbaca sebagai satu sel.
     */
    private function bacaBaris(string $teks, string $pemisah): array
    {
        $aliran = fopen('php://temp', 'r+');
        fwrite($aliran, $teks);
        rewind($aliran);

        $hasil = [];
        $nomor = 0;

        while (($sel = fgetcsv($aliran, 0, $pemisah, '"', '')) !== false) {
            $nomor++;
            $hasil[] = [$nomor, array_map(fn ($s) => trim((string) $s), $sel)];
        }

        fclose($aliran);

        return $hasil;
    }

    /**
     * Mengenali apakah kolom kedua berisi nama unit gardu, berdasarkan jumlah kolom
     * yang paling sering muncul pada baris data (sel kosong di ujung baris diabaikan).
     * Jumlah kolom >= jumlah kriteria + 2 berarti ada kolom nama.
     */
    private function deteksiKolomNama(array $semua, int $jumlah): bool
    {
        $hitung = [];

        foreach ($semua as [, $sel]) {
            if (implode('', $sel) === '') {
                continue;
            }

            $kunci = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $sel[0])));
            if (in_array($kunci, self::KATA_PENANDA, true)) {
                continue;
            }

            while (! empty($sel) && end($sel) === '') {
                array_pop($sel);
            }

            $lebar          = count($sel);
            $hitung[$lebar] = ($hitung[$lebar] ?? 0) + 1;
        }

        if (empty($hitung)) {
            return false;
        }

        arsort($hitung);

        return (int) array_key_first($hitung) >= $jumlah + 2;
    }

    /**
     * Alternatif dikenali dari KODE. Nama tidak dipakai untuk pencocokan bila kolom nama tersedia,
     * karena beberapa trafo dapat berada pada gardu yang bernama sama (kode berbeda).
     */
    private function cariAlternatif(string $kode, string $nama): ?Alternatif
    {
        $a = Alternatif::whereRaw('LOWER(kode) = ?', [mb_strtolower($kode)])->first();
        if ($a) {
            return $a;
        }

        // Data tanpa kolom nama: kolom pertama dapat berisi nama alternatif
        if ($nama === '') {
            return Alternatif::whereRaw('LOWER(nama) = ?', [mb_strtolower($kode)])->first();
        }

        return null;
    }

    private function buatAlternatif(string $kode, string $nama): Alternatif
    {
        $kodeValid = preg_match('/^[A-Za-z0-9_\-]{1,20}$/', $kode) === 1;

        return Alternatif::create([
            'kode' => $kodeValid ? $kode : null, // null = dibuat otomatis oleh model
            'nama' => $nama !== '' ? $nama : $kode,
        ]);
    }

    private function bersihkan(string $teks): string
    {
        $teks = preg_replace('/^\xEF\xBB\xBF/', '', $teks);

        if (! mb_check_encoding($teks, 'UTF-8')) {
            $teks = mb_convert_encoding($teks, 'UTF-8', 'Windows-1252');
        }

        return $teks;
    }

    /**
     * Menentukan pemisah kolom dari record pertama, dengan mengabaikan karakter di dalam tanda kutip.
     * Prioritas: tab (tempel dari spreadsheet), titik koma, koma.
     */
    private function deteksiPemisah(string $teks): string
    {
        $hitung  = ["\t" => 0, ';' => 0, ',' => 0];
        $dalam   = false;
        $panjang = min(strlen($teks), 5000);

        for ($i = 0; $i < $panjang; $i++) {
            $c = $teks[$i];

            if ($c === '"') {
                $dalam = ! $dalam;
                continue;
            }

            if ($dalam) {
                continue;
            }

            if ($c === "\n") {
                if (array_sum($hitung) > 0) {
                    break;
                }
                continue;
            }

            if (isset($hitung[$c])) {
                $hitung[$c]++;
            }
        }

        foreach (["\t", ';', ','] as $p) {
            if ($hitung[$p] > 0) {
                return $p;
            }
        }

        return ',';
    }

    /**
     * Mengubah teks angka menjadi float. Mengenali pemisah ribuan dan desimal:
     * 6,366,242,134 | 6.366.242.134 | 1.234,56 | 1,234.56 | 0,5 | 0.5 | Rp 1.000.000
     */
    private function parseAngka(string $v, string $pemisah): ?float
    {
        $v = trim(str_replace(["\u{00A0}", ' ', 'Rp', 'rp', 'RP'], '', $v));

        if ($v === '' || ! preg_match('/^-?[\d.,]+$/', $v)) {
            return null;
        }

        $adaTitik = str_contains($v, '.');
        $adaKoma  = str_contains($v, ',');

        if ($adaTitik && $adaKoma) {
            // Pemisah desimal adalah yang muncul paling akhir
            if (strrpos($v, '.') > strrpos($v, ',')) {
                $v = str_replace(',', '', $v);                        // 1,234.56
            } else {
                $v = str_replace(',', '.', str_replace('.', '', $v)); // 1.234,56
            }
        } elseif ($adaKoma) {
            $ribuan = substr_count($v, ',') > 1
                || (preg_match('/^-?\d{1,3},\d{3}$/', $v) === 1 && $pemisah !== ';');

            $v = $ribuan ? str_replace(',', '', $v) : str_replace(',', '.', $v);
        } elseif ($adaTitik) {
            $ribuan = substr_count($v, '.') > 1
                || (preg_match('/^-?\d{1,3}\.\d{3}$/', $v) === 1 && $pemisah === ';');

            if ($ribuan) {
                $v = str_replace('.', '', $v);
            }
        }

        return is_numeric($v) ? (float) $v : null;
    }
}