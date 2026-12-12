@extends('layouts.app')

@section('title', 'Detail Rapat & Absensi - Sistem Digital HMSI')
@section('header', $meeting->title ?: $meeting->typeLabel())

@section('content')
<div class="flex items-center justify-between gap-4">
    <a href="{{ route('meetings.index') }}" class="text-xs font-medium text-slate-600 hover:text-indigo-600">
        &larr; Kembali ke Daftar Rapat
    </a>
    <div class="flex flex-wrap gap-2 text-xs">
        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-medium">Hadir: {{ $summary['hadir'] }}</span>
        <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-medium">Izin: {{ $summary['izin'] }}</span>
        <span class="px-2.5 py-1 rounded-full bg-sky-100 text-sky-800 font-medium">Sakit: {{ $summary['sakit'] }}</span>
        <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 font-medium">Alpha: {{ $summary['alpha'] }}</span>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Notulensi & Detail Rapat -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
        <h2 class="font-semibold text-slate-900 text-sm mb-4">Informasi &amp; Notulensi Rapat</h2>
        <form method="POST" action="{{ route('meetings.update', $meeting) }}" class="space-y-3 text-sm">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Judul / Agenda</label>
                <input type="text" name="title" value="{{ old('title', $meeting->title) }}"
                       @disabled($isArchiveReadOnly || !auth()->user()->can('manage-members'))
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Jenis</label>
                    <select name="type" @disabled($isArchiveReadOnly || !auth()->user()->can('manage-members'))
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}" @selected($meeting->type === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal</label>
                    <input type="date" name="held_at" value="{{ $meeting->held_at->format('Y-m-d') }}"
                           @disabled($isArchiveReadOnly || !auth()->user()->can('manage-members'))
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Notulensi</label>
                <textarea name="minutes" rows="8"
                          @disabled($isArchiveReadOnly || !auth()->user()->can('manage-members'))
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">{{ old('minutes', $meeting->minutes) }}</textarea>
            </div>
            @can('manage-members')
                @if(!$isArchiveReadOnly)
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 rounded-lg transition">
                        Simpan Notulensi
                    </button>
                @endif
            @endcan
        </form>
    </div>

    <!-- Absensi Pengurus -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-slate-900 text-sm">Absensi Pengurus</h2>
                <p class="text-xs text-slate-500">Catat kehadiran seluruh pengurus aktif periode ini.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('meetings.attendances.save', $meeting) }}">
            @csrf
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">Pengurus</th>
                            <th class="px-5 py-3">Divisi</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Keterangan / Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($memberships as $mp)
                            @php
                                $att = $existingAttendances->get($mp->member_id);
                                $currentStatus = $att?->status ?? 'hadir';
                            @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="font-medium text-slate-900">{{ $mp->member->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $mp->member->nim }}</div>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">
                                    {{ $mp->division?->name ?? 'BPH' }}
                                </td>
                                <td class="px-5 py-3">
                                    <select name="attendances[{{ $mp->member_id }}][status]"
                                            @disabled($isArchiveReadOnly || !auth()->user()->can('manage-members'))
                                            class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white disabled:bg-slate-100">
                                        @foreach(['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpha' => 'Alpha'] as $val => $lbl)
                                            <option value="{{ $val }}" @selected($currentStatus === $val)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-5 py-3">
                                    <input type="text"
                                           name="attendances[{{ $mp->member_id }}][reason]"
                                           value="{{ $att?->reason }}"
                                           placeholder="Opsional jika izin/sakit..."
                                           @disabled($isArchiveReadOnly || !auth()->user()->can('manage-members'))
                                           class="w-full text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 disabled:bg-slate-100">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada pengurus aktif pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @can('manage-members')
                @if(!$isArchiveReadOnly && $memberships->isNotEmpty())
                    <div class="px-6 py-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition">
                            Simpan Absensi
                        </button>
                    </div>
                @endif
            @endcan
        </form>
    </div>
</div>
@endsection
