@extends('layouts.app')

@section('title', 'Dashboard - Sistem Digital HMSI')
@section('header', 'Dashboard')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-medium text-slate-500">Periode Terpilih</div>
        <div class="text-xl font-bold text-slate-900 mt-1">{{ $currentPeriod?->name ?? 'Belum Ada' }}</div>
        <div class="text-xs text-slate-400 mt-1">
            @if($currentPeriod)
                {{ $currentPeriod->start_date->format('d M Y') }} - {{ $currentPeriod->end_date->format('d M Y') }}
            @endif
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-medium text-slate-500">Pengurus Aktif</div>
        <div class="text-2xl font-bold text-slate-900 mt-1">{{ $totalMembers }}</div>
        <div class="text-xs text-slate-400 mt-1">Pada {{ $totalDivisions }} divisi terdaftar</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-medium text-slate-500">Iuran Kas Bulanan</div>
        <div class="text-2xl font-bold text-slate-900 mt-1">Rp {{ number_format((float) $kasAmount, 0, ',', '.') }}</div>
        <div class="text-xs text-slate-400 mt-1">Sesuai pengaturan SOP periode</div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-medium text-slate-500">Tenggat LPJ Proker</div>
        <div class="text-2xl font-bold text-slate-900 mt-1">{{ $lpjDays }} Hari</div>
        <div class="text-xs text-slate-400 mt-1">Setelah pelaksanaan kegiatan</div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-semibold text-slate-900 text-sm">Aktivitas Audit Terbaru</h2>
        @can('view-audit-logs')
            <a href="{{ route('audit-logs.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                Lihat Semua
            </a>
        @endcan
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($recentLogs as $log)
            <div class="px-6 py-3 flex items-center justify-between text-sm">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="font-medium text-slate-800">{{ $log->actor?->name ?? 'Sistem' }}</span>
                    <span class="px-2 py-0.5 text-xs rounded-full border font-medium {{ $log->actionBadgeClass() }}">
                        {{ $log->actionLabel() }}
                    </span>
                    <span class="text-slate-600">{{ $log->entityLabel() }}</span>
                    @if($log->entity_id)
                        <span class="text-xs text-slate-400">#{{ $log->entity_id }}</span>
                    @endif
                </div>
                <div class="text-xs text-slate-400">{{ $log->changed_at?->diffForHumans() }}</div>
            </div>
        @empty
            <div class="px-6 py-6 text-center text-sm text-slate-500">Belum ada aktivitas tercatat.</div>
        @endforelse
    </div>
</div>
@endsection
