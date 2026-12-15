<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Digital HMSI')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/hmsi-logo.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/hmsi-logo.jpg') }}">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
<div class="min-h-screen flex">
    <!-- Mobile Backdrop -->
    <div id="sidebar-backdrop" onclick="toggleMobileMenu()" class="fixed inset-0 bg-slate-900/50 z-30 hidden md:hidden"></div>

    <!-- Sidebar -->
    <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 transform -translate-x-full md:translate-x-0 md:sticky md:top-0 transition-transform duration-200 ease-in-out w-64 bg-hmsi-navy text-slate-100 flex-shrink-0 flex flex-col h-screen overflow-y-auto">
        <div class="px-5 py-4 border-b border-white/10 flex items-center gap-3">
            <img src="{{ asset('images/hmsi-logo.jpg') }}" alt="HMSI" class="w-10 h-10 rounded-full object-cover bg-white border border-hmsi-gold/60 flex-shrink-0">
            <div class="min-w-0">
                <div class="text-base font-bold tracking-tight text-white leading-tight">HMSI Digital</div>
                <div class="text-[11px] text-hmsi-ice truncate">UKRIDA • Sistem Informasi</div>
            </div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 text-sm">
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Dashboard
            </a>
            <a href="{{ route('members.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('members.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Anggota & Pengurus
            </a>
            <a href="{{ route('recruitments.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('recruitments.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Seleksi Calon Anggota
            </a>
            <a href="{{ route('meetings.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('meetings.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Rapat &amp; Absensi
            </a>
            <a href="{{ route('kas.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('kas.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Kas Anggota
            </a>
            <a href="{{ route('finance.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('finance.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Keuangan &amp; Saldo
            </a>
            <a href="{{ route('prokers.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('prokers.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Proker &amp; Squad
            </a>
            <a href="{{ route('letters.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('letters.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Persuratan
            </a>
            <a href="{{ route('documents.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('documents.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Arsip Dokumen
            </a>
            <a href="{{ route('evaluations.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('evaluations.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Evaluasi SDM
            </a>
            <a href="{{ route('feedbacks.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('feedbacks.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Aspirasi &amp; Laporan
            </a>
            <a href="{{ route('achievements.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('achievements.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Prestasi Anggota
            </a>
            <a href="{{ route('inventory.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('inventory.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Inventaris
            </a>
            <a href="{{ route('divisions.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('divisions.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Divisi
            </a>
            <a href="{{ route('periods.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('periods.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Periode Kepengurusan
            </a>
            <a href="{{ route('settings.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('settings.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                Pengaturan SOP
            </a>
            @can('view-audit-logs')
                <a href="{{ route('audit-logs.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('audit-logs.*') ? 'bg-hmsi-gold text-hmsi-navy-dark font-semibold shadow-sm' : 'text-slate-200 hover:bg-hmsi-navy-dark hover:text-white' }}">
                    Audit Log
                </a>
            @endcan
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
            <div class="font-medium text-slate-200 truncate">{{ auth()->user()->name }}</div>
            <div class="mt-0.5">NIM: {{ auth()->user()->nim }}</div>
            @if($currentMembership)
                <span class="inline-block mt-2 px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300 font-medium">
                    {{ $currentMembership->role->label() }}
                </span>
            @endif
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Topbar -->
        <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <button type="button" onclick="toggleMobileMenu()" aria-label="Buka Menu"
                        class="md:hidden p-2 rounded-lg border border-slate-200 text-hmsi-navy hover:bg-slate-50">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-base sm:text-lg font-semibold text-slate-900 truncate">@yield('header', 'Dashboard')</h1>
                @if($isArchiveReadOnly)
                    <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-amber-100 text-amber-800">
                        Mode Arsip (Read-Only)
                    </span>
                @elseif($currentPeriod)
                    <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-emerald-100 text-emerald-800">
                        Periode Aktif
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-3">
                @if($allPeriods->isNotEmpty())
                    <form method="POST" action="{{ route('periods.switch') }}" class="flex items-center gap-2">
                        @csrf
                        <label for="period_switcher" class="text-xs text-slate-500">Periode:</label>
                        <select id="period_switcher" name="period_id" onchange="this.form.submit()"
                                class="text-sm border-slate-300 rounded-lg py-1.5 px-2.5 bg-white border focus:ring-indigo-500 focus:border-indigo-500">
                            @foreach($allPeriods as $p)
                                <option value="{{ $p->id }}" @selected($currentPeriod?->id === $p->id)>
                                    {{ $p->name }} {{ $p->is_active ? '(Aktif)' : '(Arsip)' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <a href="{{ route('password.edit') }}"
                   class="text-xs text-hmsi-blue hover:text-hmsi-navy px-3 py-1.5 rounded-lg border border-slate-200 hover:border-hmsi-ice transition font-medium">
                    Ganti Password
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="text-sm text-slate-600 hover:text-rose-600 px-3 py-1.5 rounded-lg border border-slate-200 hover:border-rose-200 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 space-y-5 sm:space-y-6">
            @if(!auth()->user()->agreed_tata_tertib)
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="font-semibold text-amber-900 text-sm">Persetujuan Tata Tertib HMSI</div>
                        <p class="text-xs text-amber-800 mt-0.5">
                            Sesuai SOP HMSI, setiap pengurus wajib menyetujui Tata Tertib organisasi sebelum menjalankan aktivitas kepengurusan.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('tata-tertib.agree') }}" class="flex-shrink-0">
                        @csrf
                        <input type="hidden" name="agreed" value="1">
                        <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg transition">
                            Saya Menyetujui Tata Tertib
                        </button>
                    </form>
                </div>
            @endif

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script>
function toggleMobileMenu() {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    sidebar.classList.toggle('-translate-x-full');
    backdrop.classList.toggle('hidden');
}

document.addEventListener('submit', function (e) {
    const form = e.target;
    const message = form.getAttribute('data-confirm');
    if (!message) return;

    e.preventDefault();
    Swal.fire({
        title: 'Konfirmasi',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#183153',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Lanjutkan',
        cancelButtonText: 'Batal',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            form.removeAttribute('data-confirm');
            form.submit();
        }
    });
});

@if(session('success'))
Swal.fire({
    icon: 'success',
    title: 'Berhasil',
    text: @json(session('success')),
    confirmButtonColor: '#183153',
    timer: 2600,
    timerProgressBar: true,
});
@endif

@if(session('info'))
Swal.fire({
    icon: 'info',
    title: 'Tidak Ada Perubahan',
    text: @json(session('info')),
    confirmButtonColor: '#183153',
    timer: 2500,
    timerProgressBar: true,
});
@endif

@if(session('info'))
Swal.fire({
    icon: 'info',
    title: 'Tidak Ada Perubahan',
    text: @json(session('info')),
    confirmButtonColor: '#183153',
    timer: 2500,
    timerProgressBar: true,
});
@endif

@if($errors->any())
Swal.fire({
    icon: 'error',
    title: 'Gagal',
    text: @json($errors->first()),
    confirmButtonColor: '#183153',
});
@endif
</script>
</body>
</html>
