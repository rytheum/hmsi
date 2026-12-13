@extends('layouts.app')

@section('title', 'Ganti Password - Sistem Digital HMSI')
@section('header', 'Ganti Password')

@section('content')
<div class="max-w-md bg-white rounded-xl border border-slate-200 p-6">
    <h2 class="font-semibold text-hmsi-navy text-sm mb-1">Ubah Password Akun</h2>
    <p class="text-xs text-slate-500 mb-5">Pastikan password baru minimal 6 karakter.</p>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4 text-sm">
        @csrf
        @method('PUT')

        <div>
            <label for="current_password" class="block text-xs font-medium text-slate-700 mb-1">Password Saat Ini</label>
            <div class="relative">
                <input id="current_password" name="current_password" type="password" required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 pr-16">
                <button type="button"
                        onclick="const p = document.getElementById('current_password'); const s = p.type === 'password'; p.type = s ? 'text' : 'password'; this.textContent = s ? 'Sembunyi' : 'Lihat';"
                        class="absolute inset-y-0 right-2 my-auto px-2 text-xs font-medium text-hmsi-blue hover:text-hmsi-navy">
                    Lihat
                </button>
            </div>
        </div>

        <div>
            <label for="new_password" class="block text-xs font-medium text-slate-700 mb-1">Password Baru</label>
            <div class="relative">
                <input id="new_password" name="password" type="password" required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 pr-16">
                <button type="button"
                        onclick="const p = document.getElementById('new_password'); const s = p.type === 'password'; p.type = s ? 'text' : 'password'; this.textContent = s ? 'Sembunyi' : 'Lihat';"
                        class="absolute inset-y-0 right-2 my-auto px-2 text-xs font-medium text-hmsi-blue hover:text-hmsi-navy">
                    Lihat
                </button>
            </div>
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-medium text-slate-700 mb-1">Konfirmasi Password Baru</label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 pr-16">
                <button type="button"
                        onclick="const p = document.getElementById('password_confirmation'); const s = p.type === 'password'; p.type = s ? 'text' : 'password'; this.textContent = s ? 'Sembunyi' : 'Lihat';"
                        class="absolute inset-y-0 right-2 my-auto px-2 text-xs font-medium text-hmsi-blue hover:text-hmsi-navy">
                    Lihat
                </button>
            </div>
        </div>

        <button type="submit" class="w-full bg-hmsi-navy hover:bg-hmsi-navy-dark text-white font-medium py-2.5 rounded-lg transition">
            Simpan Password Baru
        </button>
    </form>
</div>
@endsection
