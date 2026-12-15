<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HMSI UKRIDA — Himpunan Mahasiswa Sistem Informasi</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/hmsi-logo.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/hmsi-logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-slate-800 antialiased">

<!-- Navbar -->
<header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-hmsi-ice/60">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ asset('images/hmsi-logo.jpg') }}" alt="Logo HMSI UKRIDA"
                 class="w-10 h-10 rounded-full object-cover border border-hmsi-gold/60 bg-white">
            <div>
                <div class="text-sm font-extrabold text-hmsi-navy leading-tight">HMSI UKRIDA</div>
                <div class="text-[11px] text-slate-500">Sistem Informasi</div>
            </div>
        </a>

        <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
            <a href="#tentang" class="hover:text-hmsi-navy transition">Tentang</a>
            <a href="#divisi" class="hover:text-hmsi-navy transition">Divisi</a>
            <a href="#fitur" class="hover:text-hmsi-navy transition">Sistem Digital</a>
        </nav>

        <div class="flex items-center gap-2">
            @auth
                <a href="{{ route('dashboard') }}"
                   class="px-4 py-2 rounded-xl bg-hmsi-navy hover:bg-hmsi-navy-dark text-white text-xs sm:text-sm font-semibold transition shadow-sm">
                    Buka Dashboard
                </a>
            @else
                <a href="{{ route('login') }}"
                   class="px-4 py-2 rounded-xl bg-hmsi-navy hover:bg-hmsi-navy-dark text-white text-xs sm:text-sm font-semibold transition shadow-sm">
                    Masuk Sistem
                </a>
            @endauth
        </div>
    </div>
</header>

<!-- Hero Section (2-Panel Brand Theme) -->
<section id="tentang" class="grid grid-cols-1 lg:grid-cols-12 min-h-[520px] border-b border-hmsi-ice/60">
    <div class="lg:col-span-7 flex flex-col justify-center px-6 sm:px-12 lg:px-16 py-14 bg-white">
        <div class="max-w-xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-hmsi-ice/50 text-hmsi-navy text-xs font-semibold uppercase tracking-wider">
                UKRIDA • Periode {{ $activePeriod?->name ?? '2026/2027' }}
            </span>

            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-hmsi-navy mt-4 leading-tight">
                HIMPUNAN MAHASISWA<br>SISTEM INFORMASI
                <span class="block text-xl sm:text-2xl font-bold text-slate-500 mt-1">(HMSI)</span>
            </h1>

            <div class="h-1.5 w-24 bg-hmsi-gold rounded-full mt-5"></div>

            <p class="text-sm sm:text-base text-slate-600 mt-5 leading-relaxed">
                Wadah aspirasi, pengembangan keilmuan, dan kolaborasi mahasiswa Program Studi Sistem Informasi UKRIDA yang dikelola secara transparan melalui Sistem Digital HMSI.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="px-6 py-3 rounded-xl bg-hmsi-navy hover:bg-hmsi-navy-dark text-white text-sm font-semibold transition shadow-sm">
                        Ke Dashboard Pengurus
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="px-6 py-3 rounded-xl bg-hmsi-navy hover:bg-hmsi-navy-dark text-white text-sm font-semibold transition shadow-sm">
                        Masuk dengan NIM
                    </a>
                @endauth
                <a href="#divisi"
                   class="px-6 py-3 rounded-xl border border-hmsi-navy/20 text-hmsi-navy hover:bg-hmsi-ice/30 text-sm font-semibold transition">
                    Lihat Divisi
                </a>
            </div>

            <!-- Live Stats -->
            <div class="mt-10 pt-8 border-t border-slate-200 grid grid-cols-3 gap-4">
                <div>
                    <div class="text-2xl font-extrabold text-hmsi-navy">{{ $membersCount }}</div>
                    <div class="text-xs text-slate-500">Pengurus Aktif</div>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-hmsi-blue">{{ $divisions->count() }}</div>
                    <div class="text-xs text-slate-500">Divisi</div>
                </div>
                <div>
                    <div class="text-2xl font-extrabold text-hmsi-gold">{{ $prokersCount }}</div>
                    <div class="text-xs text-slate-500">Program Kerja</div>
                </div>
            </div>
        </div>
    </div>

    <div class="lg:col-span-5 bg-hmsi-navy text-white flex flex-col items-center justify-center p-10 sm:p-14 relative overflow-hidden">
        <div class="absolute -top-16 -right-16 w-64 h-64 rounded-full bg-hmsi-blue/30"></div>
        <div class="absolute -bottom-20 -left-20 w-72 h-72 rounded-full bg-hmsi-gold/15"></div>

        <div class="relative z-10 flex flex-col items-center text-center">
            <img src="{{ asset('images/hmsi-logo.jpg') }}" alt="Logo HMSI UKRIDA"
                 class="w-52 h-52 sm:w-60 sm:h-60 rounded-full object-cover bg-white border-4 border-white/25 shadow-2xl">
            <div class="mt-6 text-xl font-bold tracking-wide">HMSI UKRIDA</div>
            <p class="text-xs sm:text-sm text-hmsi-ice mt-1.5 max-w-xs">
                Universitas Kristen Krida Wacana • Fakultas Teknologi Cerdas
            </p>
        </div>
    </div>
</section>

<!-- Divisi Section -->
<section id="divisi" class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <div class="text-xs font-bold uppercase tracking-wider text-hmsi-blue">Struktur Organisasi</div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-hmsi-navy mt-1">
                Divisi Kepengurusan {{ $activePeriod?->name ?? '' }}
            </h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @forelse($divisions as $div)
                <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-hmsi-navy p-6 shadow-sm">
                    <div class="text-xs font-semibold text-hmsi-gold uppercase tracking-wider">Divisi</div>
                    <h3 class="text-lg font-bold text-hmsi-navy mt-1">{{ $div->name }}</h3>
                    <p class="text-xs text-slate-500 mt-2">{{ $div->member_periods_count }} anggota aktif</p>
                </div>
            @empty
                <div class="col-span-full text-center text-sm text-slate-500 py-6">
                    Data divisi periode aktif belum tersedia.
                </div>
            @endforelse
        </div>
    </div>
</section>

<!-- Fitur Sistem Digital -->
<section id="fitur" class="py-16 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <div class="text-xs font-bold uppercase tracking-wider text-hmsi-blue">SOP Digital Terintegrasi</div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-hmsi-navy mt-1">Ekosistem Digital HMSI</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="rounded-2xl border border-slate-200 p-6">
                <div class="w-10 h-10 rounded-xl bg-hmsi-ice/60 text-hmsi-navy font-bold flex items-center justify-center mb-4">01</div>
                <h3 class="font-bold text-hmsi-navy">Keanggotaan &amp; Rapat</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Seleksi calon anggota, penempatan divisi, notulensi rapat, dan absensi pengurus per periode.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 p-6">
                <div class="w-10 h-10 rounded-xl bg-hmsi-ice/60 text-hmsi-navy font-bold flex items-center justify-center mb-4">02</div>
                <h3 class="font-bold text-hmsi-navy">Kas &amp; Keuangan</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Tagihan kas bulanan otomatis, verifikasi bukti bayar, dan buku saldo per sumber dana.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 p-6">
                <div class="w-10 h-10 rounded-xl bg-hmsi-ice/60 text-hmsi-navy font-bold flex items-center justify-center mb-4">03</div>
                <h3 class="font-bold text-hmsi-navy">Proker &amp; Approval</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Manajemen Squad, pengajuan RAB, tanda tangan proposal berjenjang, hingga arsip LPJ.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 p-6">
                <div class="w-10 h-10 rounded-xl bg-hmsi-ice/60 text-hmsi-navy font-bold flex items-center justify-center mb-4">04</div>
                <h3 class="font-bold text-hmsi-navy">Evaluasi &amp; Arsip</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">Penilaian kinerja SDM, kotak aspirasi anonim, inventaris logistik, dan audit log transparan.</p>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="bg-hmsi-navy-dark text-hmsi-ice py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
        <div class="font-semibold text-white">Himpunan Mahasiswa Sistem Informasi — UKRIDA</div>
        <div>&copy; {{ date('Y') }} Sistem Digital HMSI. All rights reserved.</div>
    </div>
</footer>

</body>
</html>
