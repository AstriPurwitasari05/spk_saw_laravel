<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') | SPK SAW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
</head>
<body>
<div class="wrapper">
    <aside class="sidebar">
        <div class="brand"><i class="fa-solid fa-bolt"></i> SPK</div>
        <ul class="menu">
            <li>
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
                    <i class="fa-solid fa-house me-1"></i> Home
                </a>
            </li>
            <li>
                <a data-bs-toggle="collapse" href="#menuData" role="button">
                    <i class="fa-solid fa-file me-1"></i> Data <i class="fa-solid fa-chevron-down arrow"></i>
                </a>
                <div class="collapse {{ request()->routeIs('alternatif.*', 'kriteria.*', 'bobot.*', 'konversi.*') ? 'show' : '' }}" id="menuData">
                    <div class="submenu">
                        <a href="{{ route('alternatif.index') }}" class="{{ request()->routeIs('alternatif.*') ? 'active' : '' }}">Alternatif</a>
                        <a href="{{ route('kriteria.index') }}" class="{{ request()->routeIs('kriteria.*') ? 'active' : '' }}">Kriteria</a>
                        <a href="{{ route('bobot.index') }}" class="{{ request()->routeIs('bobot.*') ? 'active' : '' }}">Bobot AHP</a>
                        <a href="{{ route('konversi.index') }}" class="{{ request()->routeIs('konversi.*') ? 'active' : '' }}">Konversi Skor</a>
                    </div>
                </div>
            </li>
            <li>
                <a data-bs-toggle="collapse" href="#menuMatriks" role="button">
                    <i class="fa-solid fa-table-cells me-1"></i> Matriks <i class="fa-solid fa-chevron-down arrow"></i>
                </a>
                <div class="collapse {{ request()->routeIs('matriks.*') ? 'show' : '' }}" id="menuMatriks">
                    <div class="submenu">
                        <a href="{{ route('matriks.keputusan') }}" class="{{ request()->routeIs('matriks.keputusan', 'matriks.create') ? 'active' : '' }}">Keputusan</a>
                        <a href="{{ route('matriks.ternormalisasi') }}" class="{{ request()->routeIs('matriks.ternormalisasi') ? 'active' : '' }}">Ternormalisasi</a>
                        <a href="{{ route('matriks.impor') }}" class="{{ request()->routeIs('matriks.impor*') ? 'active' : '' }}">Impor Data</a>
                    </div>
                </div>
            </li>
            <li>
                <a href="{{ route('preferensi') }}" class="{{ request()->routeIs('preferensi') ? 'active' : '' }}">
                    <i class="fa-solid fa-percent me-1"></i> Nilai Preferensi
                </a>
            </li>
            <li>
                <a href="{{ route('grafik') }}" class="{{ request()->routeIs('grafik') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-column me-1"></i> Grafik
                </a>
            </li>
            <li>
                <a href="{{ route('akun.edit') }}" class="{{ request()->routeIs('akun.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-gear me-1"></i> Akun
                </a>
            </li>
            <li class="divider"></li>
            <li>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket me-1"></i> Keluar</button>
                </form>
            </li>
        </ul>
    </aside>

    <main class="content">
        <div class="content-body">
            @if (session('success'))
                <div class="alert alert-success py-2">{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning py-2">{{ session('warning') }}</div>
            @endif

            @yield('content')
        </div>
        <div class="footer-note">Created With <i class="fa-solid fa-heart" style="color:#ec407a"></i> By Kelompok 5</div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>