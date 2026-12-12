@extends('layouts.app')

@section('title', 'Rapat & Absensi - Sistem Digital HMSI')
@section('header', 'Rapat & Absensi')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-900 text-sm">Daftar Rapat ({{ $currentPeriod?->name ?? '-' }})</h2>
            <form method="GET" class="flex gap-2">
                <select name="type" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Jenis Rapat</option>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($meetings as $meeting)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('meetings.show', $meeting) }}" class="font-semibold text-slate-900 hover:text-indigo-600">
                                {{ $meeting->title ?: $meeting->typeLabel() }}
                            </a>
                            <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-50 text-indigo-700 font-medium">
                                {{ $meeting->typeLabel() }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            Tanggal: {{ $meeting->held_at->format('d M Y') }}
                            • Hadir: <span class="font-medium text-emerald-700">{{ $meeting->hadir_count }}</span> / {{ $meeting->attendances_count }} tercatat
                            • Notulensi: {{ $meeting->minutes ? 'Tersedia' : 'Belum diisi' }}
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('meetings.show', $meeting) }}"
                           class="px-3 py-1.5 text-xs font-medium rounded-lg border border-indigo-200 text-indigo-700 hover:bg-indigo-50">
                            Notulensi &amp; Absensi
                        </a>
                        @can('manage-members')
                            @if(!$isArchiveReadOnly)
                                <form method="POST" action="{{ route('meetings.destroy', $meeting) }}" onsubmit="return confirm('Hapus rapat ini beserta seluruh data absensinya?')">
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
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada rapat tercatat pada periode ini.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $meetings->links() }}
        </div>
    </div>

    @can('manage-members')
        @if(!$isArchiveReadOnly)
            <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
                <h2 class="font-semibold text-slate-900 text-sm mb-4">Buat Rapat Baru</h2>
                <form method="POST" action="{{ route('meetings.store') }}" class="space-y-3 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Judul / Agenda Rapat</label>
                        <input type="text" name="title" placeholder="Contoh: Rapat Pleno I" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Rapat</label>
                            <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                @foreach($types as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal</label>
                            <input type="date" name="held_at" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Notulensi Awal (Opsional)</label>
                        <textarea name="minutes" rows="4" placeholder="Catat poin pembahasan rapat..." class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                        Simpan &amp; Isi Absensi
                    </button>
                </form>
            </div>
        @endif
    @endcan
</div>
@endsection
