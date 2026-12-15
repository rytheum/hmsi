@extends('layouts.app')

@section('title', 'Evaluasi SDM - Sistem Digital HMSI')
@section('header', 'Evaluasi Kinerja & Temuan SDM')

@section('content')
@php
    $canEval = !$isArchiveReadOnly && auth()->user()->hasRoleInPeriod($currentPeriod, [
        \App\Enums\MemberRole::Ketua,
        \App\Enums\MemberRole::Wakil,
        \App\Enums\MemberRole::Sekretaris,
        \App\Enums\MemberRole::Koordinator,
    ]);
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Indikator & Input Nilai -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5 h-fit">
        <div>
            <h2 class="font-semibold text-slate-900 text-sm">Indikator Evaluasi</h2>
            <p class="text-xs text-slate-500">Bobot penilaian periode {{ $currentPeriod?->name ?? '-' }}.</p>
        </div>

        @if($canEval)
            <form method="POST" action="{{ route('evaluations.indicators.store') }}" class="flex gap-2 text-xs">
                @csrf
                <input type="text" name="name" placeholder="Nama indikator" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                <input type="number" step="0.1" name="weight" value="1" required class="w-16 rounded-lg border border-slate-300 px-2 py-1.5">
                <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-lg font-medium">+</button>
            </form>
        @endif

        <div class="divide-y divide-slate-100 border-t border-slate-100 text-xs">
            @forelse($indicators as $ind)
                <div class="py-2 flex items-center justify-between">
                    <span>{{ $ind->name }} <span class="text-slate-400">(Bobot: {{ $ind->weight }})</span></span>
                    @if($canEval)
                        <form method="POST" action="{{ route('evaluations.indicators.destroy', $ind) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:text-rose-700">Hapus</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="py-4 text-center text-slate-400">Belum ada indikator.</div>
            @endforelse
        </div>

        @if($canEval && $indicators->isNotEmpty())
            <div class="pt-4 border-t border-slate-200">
                <h3 class="font-semibold text-slate-900 text-sm mb-3">Input Nilai Bulanan</h3>
                <form method="POST" action="{{ route('evaluations.scores.store') }}" class="space-y-2.5 text-xs">
                    @csrf
                    <select name="member_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        @foreach($memberships as $mp)
                            <option value="{{ $mp->member_id }}">
                                {{ $mp->member->name }} ({{ $mp->division?->name ?? 'BPH' }}) — Squad: {{ $squadCounts[$mp->member_id] ?? 0 }}, Hadir: {{ $attendanceCounts[$mp->member_id] ?? 0 }}
                            </option>
                        @endforeach
                    </select>
                    <select name="indicator_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        @foreach($indicators as $ind)
                            <option value="{{ $ind->id }}">{{ $ind->name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="month" name="month" value="{{ $month }}" required class="rounded-lg border border-slate-300 px-2.5 py-2">
                        <input type="number" step="0.01" min="0" max="100" name="score" placeholder="Skor (0-100)" required class="rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 rounded-lg">
                        Simpan Nilai
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- Daftar Nilai & Temuan -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-semibold text-slate-900 text-sm">Rekap Nilai Evaluasi ({{ $month }})</h2>
                <form method="GET" class="flex gap-2">
                    <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                </form>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($scores as $sc)
                    <div class="px-6 py-3 flex items-center justify-between text-xs">
                        <div>
                            <span class="font-semibold text-slate-800">{{ $sc->member?->name }}</span>
                            <span class="text-slate-500">• {{ $sc->indicator?->name }}</span>
                            <div class="text-slate-400">Penilai: {{ $sc->evaluator?->name ?? '-' }}</div>
                        </div>
                        <span class="text-sm font-bold text-indigo-700">{{ $sc->score }}</span>
                    </div>
                @empty
                    <div class="px-6 py-6 text-center text-xs text-slate-400">Belum ada nilai pada bulan {{ $month }}.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <h2 class="font-semibold text-slate-900 text-sm">Temuan &amp; Tindak Lanjut Evaluasi (Pasal 5.3)</h2>

            @if($canEval)
                <form method="POST" action="{{ route('evaluations.findings.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2 text-xs">
                    @csrf
                    <select name="member_id" required class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        @foreach($memberships as $mp)
                            <option value="{{ $mp->member_id }}">{{ $mp->member->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="indicator_type" placeholder="Jenis temuan" required class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <select name="step_status" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        @foreach(\App\Models\EvalFinding::STEP_STATUSES as $k => $lbl)
                            <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bg-indigo-600 text-white font-medium rounded-lg px-3 py-1.5">+ Catat Temuan</button>
                </form>
            @endif

            <div class="divide-y divide-slate-100 border-t border-slate-100">
                @forelse($findings as $f)
                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-semibold text-slate-800">{{ $f->member?->name }}</span>
                            <span class="text-slate-500">• {{ $f->indicator_type }}</span>
                            <span class="px-2 py-0.5 rounded-full ml-1 {{ $f->escalated_to_chair ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $f->stepLabel() }}
                            </span>
                        </div>
                        @if($canEval && $f->step_status !== 'lapor_ketua')
                            <form method="POST" action="{{ route('evaluations.findings.status', $f) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="step_status" value="{{ $f->step_status === 'komunikasi_langsung' ? 'rapat_evaluasi' : 'lapor_ketua' }}">
                                <button type="submit" class="px-2.5 py-1 border border-slate-200 rounded hover:bg-slate-50 font-medium">
                                    Eskalasi Tahap Berikutnya
                                </button>
                            </form>
                        @elseif($canEval && $f->step_status === 'lapor_ketua')
                            <form method="POST" action="{{ route('evaluations.findings.destroy', $f) }}" data-confirm="Hapus temuan evaluasi ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 border border-rose-200 text-rose-600 rounded hover:bg-rose-50 font-medium">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="py-4 text-center text-xs text-slate-400">Belum ada temuan evaluasi.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
