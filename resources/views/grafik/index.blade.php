@extends('layouts.app')

@section('title', 'Grafik')

@section('content')
@if ($totalAlternatif === 0)
    <div class="alert alert-warning">
        Belum ada data untuk ditampilkan. Isi Matriks Keputusan terlebih dahulu.
    </div>
@else
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        {{-- Filter kategori gardu --}}
        <form method="GET" action="{{ route('grafik') }}" class="d-flex align-items-end gap-2">
            <div>
                <label for="kategori" class="form-label small fw-bold mb-1">Kategori gardu</label>
                <select name="kategori" id="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="semua" @selected($kategori === 'semua')>Semua ({{ $totalAlternatif }})</option>
                    @foreach (array_merge(\App\Models\Alternatif::KATEGORI, ['Lainnya']) as $k)
                        @if (($jumlahKategori[$k] ?? 0) > 0 || $kategori === $k)
                            <option value="{{ $k }}" @selected($kategori === $k)>{{ $k }} ({{ $jumlahKategori[$k] ?? 0 }})</option>
                        @endif
                    @endforeach
                </select>
            </div>
            @if ($kategori !== 'semua')
                <a href="{{ route('grafik') }}" class="btn btn-outline-secondary btn-sm">Atur ulang</a>
            @endif
        </form>

        @if (! $ranking->isEmpty())
            <button type="button" class="btn btn-tambah btn-sm" onclick="unduhSemua()">
                <i class="fa-solid fa-download me-1"></i> Unduh Semua Grafik
            </button>
        @endif
    </div>

    <div class="small text-muted mb-3">
        Menampilkan {{ $ranking->count() }} dari {{ $totalAlternatif }} alternatif.
        Nilai dan peringkat dihitung dari seluruh alternatif, sehingga tidak berubah ketika grafik disaring.
    </div>

    @if ($ranking->isEmpty())
        <div class="alert alert-warning">Tidak ada alternatif berkategori {{ $kategori }}.</div>
    @else
    <div class="row g-4">
        {{-- 1. Peringkat --}}
        <div class="col-12">
            <div class="card box">
                <div class="card-header box-header d-flex justify-content-between align-items-center">
                    <span>Grafik Peringkat Nilai Preferensi</span>
                    <button type="button" class="btn btn-light btn-sm" onclick="unduh('ranking')">
                        <i class="fa-solid fa-download me-1"></i> Unduh PNG
                    </button>
                </div>
                <div class="card-body">
                    <div style="position:relative;height:400px">
                        <canvas id="gRanking"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Bobot --}}
        <div class="col-lg-5">
            <div class="card box h-100">
                <div class="card-header box-header d-flex justify-content-between align-items-center">
                    <span>Komposisi Bobot Kriteria</span>
                    <button type="button" class="btn btn-light btn-sm" onclick="unduh('bobot')">
                        <i class="fa-solid fa-download me-1"></i> Unduh PNG
                    </button>
                </div>
                <div class="card-body">
                    <div style="position:relative;height:420px">
                        <canvas id="gBobot"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Radar --}}
        <div class="col-lg-7">
            <div class="card box h-100">
                <div class="card-header box-header d-flex justify-content-between align-items-center">
                    <span>Profil Nilai Ternormalisasi</span>
                    <button type="button" class="btn btn-light btn-sm" onclick="unduh('radar')">
                        <i class="fa-solid fa-download me-1"></i> Unduh PNG
                    </button>
                </div>
                <div class="card-body">
                    <div style="position:relative;height:420px">
                        <canvas id="gRadar"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Kontribusi --}}
        <div class="col-12">
            <div class="card box">
                <div class="card-header box-header d-flex justify-content-between align-items-center">
                    <span>Kontribusi Kriteria terhadap Nilai Preferensi</span>
                    <button type="button" class="btn btn-light btn-sm" onclick="unduh('kontribusi')">
                        <i class="fa-solid fa-download me-1"></i> Unduh PNG
                    </button>
                </div>
                <div class="card-body">
                    <div style="position:relative;height:420px">
                        <canvas id="gKontribusi"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
    (function () {
        const ranking    = @json($ranking);
        const bobot      = @json($bobot);
        const radar      = @json($radar);
        const kontribusi = @json($kontribusi);
        const akhiran    = @json($akhiranJudul);

        const charts = {};

        // Palet warna
        const pink  = ['#c2185b', '#e0407f', '#ec6c9a', '#f48fb1', '#f8bbd0'];
        const palet = ['#c2185b', '#ec407a', '#f48fb1', '#8e24aa', '#ba68c8',
                       '#ff7043', '#ffb300', '#26a69a', '#5c6bc0', '#78909c'];
        const warna = (i) => palet[i % palet.length];

        Chart.defaults.font.family = "'Nunito', sans-serif";
        Chart.defaults.color = '#5b2a3f';

        // Latar putih agar gambar hasil unduhan tidak transparan
        const latarPutih = {
            id: 'latarPutih',
            beforeDraw(chart) {
                const ctx = chart.ctx;
                ctx.save();
                ctx.globalCompositeOperation = 'destination-over';
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, chart.width, chart.height);
                ctx.restore();
            }
        };

        // Menampilkan nilai di atas batang
        const labelNilai = {
            id: 'labelNilai',
            afterDatasetsDraw(chart) {
                const ctx  = chart.ctx;
                const meta = chart.getDatasetMeta(0);
                meta.data.forEach((batang, i) => {
                    const nilai = chart.data.datasets[0].data[i];
                    ctx.save();
                    ctx.fillStyle = '#4a0d2b';
                    ctx.font = "bold 12px 'Nunito', sans-serif";
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(Number(nilai).toFixed(4), batang.x, batang.y - 6);
                    ctx.restore();
                });
            }
        };

        const opsiDasar = {
            responsive: true,
            maintainAspectRatio: false,
            devicePixelRatio: 2,
            animation: { duration: 900 }
        };

        const judul = (teks) => ({ display: true, text: teks, font: { size: 16, weight: 'bold' }, padding: { bottom: 16 } });
        const labelAlternatif = ranking.map(r => [r.kode, r.nama]);

        // 1. Peringkat nilai preferensi
        charts.ranking = new Chart(document.getElementById('gRanking'), {
            type: 'bar',
            data: {
                labels: labelAlternatif,
                datasets: [{
                    label: 'Nilai Preferensi',
                    data: ranking.map(r => r.nilai),
                    backgroundColor: ranking.map((_, i) => pink[Math.min(i, pink.length - 1)]),
                    borderRadius: 8,
                    maxBarThickness: 70
                }]
            },
            options: {
                ...opsiDasar,
                plugins: {
                    title: judul('Peringkat Alternatif Berdasarkan Nilai Preferensi (V)' + akhiran),
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            afterLabel: (c) => 'Peringkat ke-' + ranking[c.dataIndex].peringkat
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, grace: '12%', title: { display: true, text: 'Nilai Preferensi' } }
                }
            },
            plugins: [latarPutih, labelNilai]
        });

        // 2. Komposisi bobot kriteria
        charts.bobot = new Chart(document.getElementById('gBobot'), {
            type: 'doughnut',
            data: {
                labels: bobot.labels,
                datasets: [{
                    data: bobot.data,
                    backgroundColor: bobot.data.map((_, i) => warna(i)),
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 12
                }]
            },
            options: {
                ...opsiDasar,
                cutout: '55%',
                plugins: {
                    title: judul('Komposisi Bobot Kriteria (%)'),
                    legend: { position: 'bottom', labels: { boxWidth: 14 } },
                    tooltip: {
                        callbacks: {
                            label: (c) => ' ' + c.label + ': ' + c.parsed + '%'
                        }
                    }
                }
            },
            plugins: [latarPutih]
        });

        // 3. Profil nilai ternormalisasi (radar)
        charts.radar = new Chart(document.getElementById('gRadar'), {
            type: 'radar',
            data: {
                labels: radar.labels,
                datasets: radar.datasets.map((d, i) => ({
                    label: d.label,
                    data: d.data,
                    borderColor: warna(i),
                    backgroundColor: warna(i) + '33',
                    pointBackgroundColor: warna(i),
                    borderWidth: 2
                }))
            },
            options: {
                ...opsiDasar,
                plugins: {
                    title: judul('Perbandingan Nilai Ternormalisasi (R) per Kriteria' + akhiran),
                    legend: { position: 'bottom', labels: { boxWidth: 14 } }
                },
                scales: {
                    r: {
                        min: 0,
                        max: 1,
                        ticks: { stepSize: 0.2, backdropColor: 'transparent' },
                        pointLabels: { font: { size: 13, weight: 'bold' } }
                    }
                }
            },
            plugins: [latarPutih]
        });

        // 4. Kontribusi kriteria (batang bertumpuk)
        charts.kontribusi = new Chart(document.getElementById('gKontribusi'), {
            type: 'bar',
            data: {
                labels: labelAlternatif,
                datasets: kontribusi.map((d, i) => ({
                    label: d.label,
                    data: d.data,
                    backgroundColor: warna(i),
                    borderColor: '#ffffff',
                    borderWidth: 1
                }))
            },
            options: {
                ...opsiDasar,
                plugins: {
                    title: judul('Kontribusi Setiap Kriteria terhadap Nilai Preferensi (w x r)' + akhiran),
                    legend: { position: 'bottom', labels: { boxWidth: 14 } }
                },
                scales: {
                    x: { stacked: true },
                    y: { stacked: true, beginAtZero: true, title: { display: true, text: 'Kontribusi' } }
                }
            },
            plugins: [latarPutih]
        });

        // Unduh satu grafik
        window.unduh = function (kunci) {
            const chart = charts[kunci];
            if (!chart) { return; }

            const tautan = document.createElement('a');
            tautan.href = chart.toBase64Image('image/png', 1);
            tautan.download = 'grafik-' + kunci + (akhiran ? '-' + akhiran.replace(' - Kategori ', '').toLowerCase() : '') + '.png';
            document.body.appendChild(tautan);
            tautan.click();
            document.body.removeChild(tautan);
        };

        // Unduh seluruh grafik secara berurutan
        window.unduhSemua = function () {
            Object.keys(charts).forEach(function (kunci, i) {
                setTimeout(function () { window.unduh(kunci); }, i * 600);
            });
        };
    })();
    </script>
    @endif
@endif
@endsection