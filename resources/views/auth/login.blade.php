<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Sistem Digital HMSI UKRIDA</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/hmsi-logo.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/hmsi-logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
<div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-2 border border-hmsi-ice">
    <!-- Left Panel: Login Form -->
    <div class="p-8 sm:p-10 flex flex-col justify-center">
        <div class="mb-6">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-hmsi-ice/50 text-hmsi-navy text-[11px] font-semibold uppercase tracking-wider">
                UKRIDA • Sistem Digital
            </div>
            <h1 class="text-2xl font-extrabold text-hmsi-navy mt-3 leading-tight">
                HIMPUNAN MAHASISWA<br>SISTEM INFORMASI
            </h1>
            <p class="text-sm text-slate-500 mt-1.5">Masuk menggunakan NIM terdaftar.</p>
            <div class="h-1 w-16 bg-hmsi-gold rounded-full mt-3"></div>
        </div>

        @if($errors->any())
            <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label for="login" class="block text-sm font-medium text-hmsi-navy mb-1">NIM</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                       placeholder="Contoh: 422024005"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-hmsi-blue focus:ring-2 focus:ring-hmsi-blue/20 outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-hmsi-navy mb-1">Password</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-20 text-sm focus:border-hmsi-blue focus:ring-2 focus:ring-hmsi-blue/20 outline-none">
                    <button type="button"
                            onclick="const p = document.getElementById('password'); const show = p.type === 'password'; p.type = show ? 'text' : 'password'; this.textContent = show ? 'Sembunyi' : 'Lihat';"
                            class="absolute inset-y-0 right-2 my-auto px-2.5 py-1 text-xs font-medium text-hmsi-blue hover:text-hmsi-navy">
                        Lihat
                    </button>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-hmsi-navy focus:ring-hmsi-blue">
                Ingat saya
            </label>

            <button type="submit"
                    class="w-full bg-hmsi-navy hover:bg-hmsi-navy-dark text-white font-semibold py-2.5 rounded-xl text-sm transition shadow-sm">
                Masuk
            </button>
        </form>
    </div>

    <!-- Right Panel: Brand Visual -->
    <div class="hidden md:flex flex-col items-center justify-center bg-hmsi-navy text-white p-10 relative overflow-hidden">
        <div class="absolute -top-12 -right-12 w-48 h-48 rounded-full bg-hmsi-blue/30"></div>
        <div class="absolute -bottom-16 -left-16 w-56 h-56 rounded-full bg-hmsi-gold/15"></div>

        <div class="relative z-10 flex flex-col items-center text-center">
            <img src="{{ asset('images/hmsi-logo.jpg') }}" alt="Logo HMSI UKRIDA"
                 class="w-48 h-48 rounded-full object-cover shadow-xl border-4 border-white/20 bg-white">
            <div class="mt-6 text-lg font-bold tracking-wide">HMSI UKRIDA</div>
            <p class="text-xs text-hmsi-ice mt-1 max-w-xs">
                Platform Manajemen Organisasi, Program Kerja, Keuangan, dan Evaluasi Pengurus.
            </p>
        </div>
    </div>
</div>
</body>
</html>
