@extends('layouts.app')

@section('title', 'Periode Kepengurusan - Sistem Digital HMSI')
@section('header', 'Periode Kepengurusan')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-900 text-sm">Daftar Periode</h2>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach($periods as $period)
                <div class="px-6 py-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-slate-900">{{ $period->name }}</span>
                                @if($period->is_active)
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-700 font-medium">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-600">Arsip</span>
                                @endif
                                @if($currentPeriod?->id === $period->id)
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-700 font-medium">Sedang Dilihat</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $period->start_date->format('d M Y') }} – {{ $period->end_date->format('d M Y') }}
                                • {{ $period->divisions_count }} divisi
                                • {{ $period->member_periods_count }} pengurus
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($currentPeriod?->id !== $period->id)
                                <form method="POST" action="{{ route('periods.switch') }}">
                                    @csrf
                                    <input type="hidden" name="period_id" value="{{ $period->id }}">
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50">
                                        Lihat Periode
                                    </button>
                                </form>
                            @endif
                            @can('manage-periods')
                                @if(!$period->is_active)
                                    <form method="POST" action="{{ route('periods.activate', $period) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-indigo-200 text-indigo-700 hover:bg-indigo-50">
                                            Jadikan Aktif
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('periods.destroy', $period) }}" onsubmit="return confirm('Hapus periode {{ $period->name }}? Semua data terkait periode ini akan ikut terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    </div>

                    @can('manage-periods')
                        <details class="group">
                            <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-700 select-none inline-block">
                                Edit Nama & Tanggal Periode
                            </summary>
                            <form method="POST" action="{{ route('periods.update', $period) }}" class="mt-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-xs">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="block font-medium text-slate-600 mb-1">Nama</label>
                                    <input type="text" name="name" value="{{ $period->name }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                </div>
                                <div>
                                    <label class="block font-medium text-slate-600 mb-1">Tanggal Mulai</label>
                                    <input type="date" name="start_date" value="{{ $period->start_date->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                </div>
                                <div>
                                    <label class="block font-medium text-slate-600 mb-1">Tanggal Selesai</label>
                                    <input type="date" name="end_date" value="{{ $period->end_date->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                </div>
                                <div>
                                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-1.5 px-3 rounded-lg transition">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </details>
                    @endcan
                </div>
            @endforeach
        </div>
    </div>

    @can('manage-periods')
        <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
            <h2 class="font-semibold text-slate-900 text-sm mb-4">Buat Periode Baru & Transisi</h2>
            <form method="POST" action="{{ route('periods.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Periode</label>
                    <input type="text" name="name" placeholder="2027/2028" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Mulai</label>
                        <input type="date" name="start_date" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Selesai</label>
                        <input type="date" name="end_date" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 space-y-2.5">
                    <div class="text-xs font-semibold text-slate-700">Transisi Data (Opsional)</div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Salin Dari Periode</label>
                        <select name="copy_from_period_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            <option value="">Kosong (Mulai dari nol)</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" @selected($p->is_active)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="copy_divisions" value="1" checked class="rounded border-slate-300 text-indigo-600">
                        Salin struktur divisi (bisa diubah terpisah nanti)
                    </label>
                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="copy_settings" value="1" checked class="rounded border-slate-300 text-indigo-600">
                        Salin pengaturan SOP
                    </label>
                    <label class="flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="copy_members" value="1" checked class="rounded border-slate-300 text-indigo-600">
                        Lanjutkan pengurus aktif
                    </label>
                    <div class="grid grid-cols-2 gap-2 pl-5">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Min. Angkatan</label>
                            <input type="number" name="min_angkatan" placeholder="2025" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Pengecualian NIM</label>
                            <input type="text" name="keep_nims" placeholder="422024005" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-400 pl-5">
                        Contoh: Min. Angkatan <b>2025</b> &amp; Pengecualian NIM <b>422024005</b> agar angkatan 2024 gugur kecuali Ketua Josevan.
                    </p>
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-600 pt-1">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-indigo-600">
                    Langsung aktifkan periode ini
                </label>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                    Simpan Periode
                </button>
            </form>
        </div>
    @endcan
</div>
@endsection
