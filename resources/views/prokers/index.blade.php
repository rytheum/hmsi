@extends('layouts.app')

@section('title', 'Program Kerja - Sistem Digital HMSI')
@section('header', 'Program Kerja & Squad')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="{{ !$isArchiveReadOnly ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-900 text-sm">Daftar Program Kerja ({{ $currentPeriod?->name ?? '-' }})</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <select name="division_id" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Divisi</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}" @selected(request('division_id') == $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Status</option>
                    @foreach(['rencana', 'berjalan', 'selesai', 'batal'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($prokers as $proker)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('prokers.show', $proker) }}" class="font-semibold text-slate-900 hover:text-indigo-600">
                                {{ $proker->name }}
                            </a>
                            <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-50 text-indigo-700 font-medium capitalize">
                                {{ $proker->status }}
                            </span>
                            @if($proker->in_rpk)
                                <span class="px-2 py-0.5 text-xs rounded-full bg-emerald-50 text-emerald-700">RPK</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            PJ: {{ $proker->leadDivision?->name ?? 'BPH' }}
                            • Ketua Pelaksana: {{ $proker->squad?->chair?->name ?? 'Belum ditentukan' }}
                            • Rencana: {{ $proker->planned_date?->format('d M Y') ?? '-' }}
                            • Est. Dana: Rp {{ number_format((float) $proker->est_budget, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('prokers.show', $proker) }}"
                           class="px-3 py-1.5 text-xs font-medium rounded-lg border border-indigo-200 text-indigo-700 hover:bg-indigo-50">
                            Kelola Proker
                        </a>
                        @if(!$isArchiveReadOnly && auth()->user()->hasRoleInPeriod($currentPeriod, [\App\Enums\MemberRole::Ketua, \App\Enums\MemberRole::Wakil, \App\Enums\MemberRole::Sekretaris, \App\Enums\MemberRole::Bendahara, \App\Enums\MemberRole::Koordinator]))
                            <form method="POST" action="{{ route('prokers.destroy', $proker) }}" onsubmit="return confirm('Hapus proker ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada Program Kerja pada periode ini.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $prokers->links() }}
        </div>
    </div>

    @if(!$isArchiveReadOnly && auth()->user()->hasRoleInPeriod($currentPeriod, [\App\Enums\MemberRole::Ketua, \App\Enums\MemberRole::Wakil, \App\Enums\MemberRole::Sekretaris, \App\Enums\MemberRole::Bendahara, \App\Enums\MemberRole::Koordinator]))
        <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
            <h2 class="font-semibold text-slate-900 text-sm mb-4">Tambah Program Kerja (RPK)</h2>
            <form method="POST" action="{{ route('prokers.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Proker</label>
                    <input type="text" name="name" required placeholder="Contoh: Seminar Nasional SI" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Divisi PJ</label>
                        <select name="lead_division_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">BPH</option>
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Rencana</label>
                        <input type="date" name="planned_date" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Estimasi Dana (Rp)</label>
                        <input type="number" name="est_budget" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Sumber Dana</label>
                        <select name="fund_source_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Pilih Sumber</option>
                            @foreach($fundSources as $src)
                                <option value="{{ $src->id }}">{{ $src->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Target Peserta</label>
                    <input type="text" name="target_participants" placeholder="Mahasiswa SI" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tujuan</label>
                    <textarea name="goal" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="in_rpk" value="1" checked class="rounded border-slate-300 text-indigo-600">
                    Masuk dalam RPK
                </label>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                    Simpan Proker
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
