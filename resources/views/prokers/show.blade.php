@extends('layouts.app')

@section('title', $proker->name . ' - Sistem Digital HMSI')
@section('header', $proker->name)

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <a href="{{ route('prokers.index') }}" class="text-xs font-medium text-slate-600 hover:text-indigo-600">
        &larr; Kembali ke Daftar Proker
    </a>
    <div class="flex items-center gap-2 text-xs">
        <span class="px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-800 font-medium capitalize">Status: {{ $proker->status }}</span>
        @if($proker->squad)
            <span class="px-2.5 py-1 rounded-full {{ $proker->squad->status === 'bubar' ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-800' }} font-medium capitalize">
                Squad: {{ $proker->squad->status }}
                @if($proker->squad->dissolved_at)
                    ({{ $proker->squad->dissolved_at->format('d M Y') }})
                @endif
            </span>
        @endif
    </div>
</div>

@php
    $canEditProker = !$isArchiveReadOnly && auth()->user()->hasRoleInPeriod($currentPeriod, [
        \App\Enums\MemberRole::Ketua,
        \App\Enums\MemberRole::Wakil,
        \App\Enums\MemberRole::Sekretaris,
        \App\Enums\MemberRole::Bendahara,
        \App\Enums\MemberRole::Koordinator,
    ]);
@endphp

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- 1. Info Proker -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-semibold text-slate-900 text-sm mb-4">Informasi Program Kerja</h2>
        <form method="POST" action="{{ route('prokers.update', $proker) }}" class="space-y-3 text-sm">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama Proker</label>
                <input type="text" name="name" value="{{ $proker->name }}" @disabled(!$canEditProker) class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Divisi PJ</label>
                    <select name="lead_division_id" @disabled(!$canEditProker) class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
                        <option value="">BPH</option>
                        @foreach($divisions as $div)
                            <option value="{{ $div->id }}" @selected($proker->lead_division_id === $div->id)>{{ $div->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                    <select name="status" @disabled(!$canEditProker) class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
                        @foreach(['rencana', 'berjalan', 'selesai', 'batal'] as $st)
                            <option value="{{ $st }}" @selected($proker->status === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Rencana</label>
                    <input type="date" name="planned_date" value="{{ $proker->planned_date?->format('Y-m-d') }}" @disabled(!$canEditProker) class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Estimasi Dana (Rp)</label>
                    <input type="number" name="est_budget" value="{{ (int) $proker->est_budget }}" @disabled(!$canEditProker) class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
                </div>
            </div>
            @if($canEditProker)
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg transition">
                    Simpan Info Proker
                </button>
            @endif
        </form>
    </div>

    <!-- 2. Squad (Kepanitiaan) -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <h2 class="font-semibold text-slate-900 text-sm">Kepanitiaan (Squad)</h2>

        @if($canEditProker)
            <form method="POST" action="{{ route('prokers.squad.save', $proker) }}" class="flex gap-2 items-end text-xs">
                @csrf
                <div class="flex-1">
                    <label class="block font-medium text-slate-600 mb-1">Ketua Pelaksana</label>
                    <select name="chair_member_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        @foreach($activeMembers as $mp)
                            <option value="{{ $mp->member_id }}" @selected($proker->squad?->chair_member_id === $mp->member_id)>
                                {{ $mp->member->name }} ({{ $mp->member->nim }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white font-medium rounded-lg">
                    Simpan Ketua
                </button>
            </form>

            @if($proker->squad)
                <form method="POST" action="{{ route('prokers.squad.members.add', $proker) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs pt-2 border-t border-slate-100">
                    @csrf
                    <select name="member_id" required class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        @foreach($activeMembers as $mp)
                            <option value="{{ $mp->member_id }}">{{ $mp->member->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="field" placeholder="Bidang (Acara/Humas/dll)" required class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-3 py-1.5">
                        + Panitia
                    </button>
                </form>
            @endif
        @endif

        <div class="divide-y divide-slate-100 border-t border-slate-100">
            @forelse($proker->squad?->members ?? [] as $sm)
                <div class="py-2 flex items-center justify-between text-xs">
                    <div>
                        <span class="font-medium text-slate-800">{{ $sm->member?->name }}</span>
                        <span class="text-slate-500">• {{ $sm->field }}</span>
                    </div>
                    @if($canEditProker)
                        <form method="POST" action="{{ route('prokers.squad.members.remove', $sm) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:text-rose-700">Hapus</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="py-4 text-center text-xs text-slate-400">Belum ada anggota panitia.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- 3. Proposal & Tahap Persetujuan (Pasal 10) -->
<div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold text-slate-900 text-sm">Proposal &amp; Persetujuan Berjenjang (Pasal 10)</h2>
            <p class="text-xs text-slate-500">Tahap berikutnya terkunci sampai tahap sebelumnya berstatus selesai.</p>
        </div>
        @if($canEditProker)
            <form method="POST" action="{{ route('prokers.proposals.store', $proker) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 text-xs">
                @csrf
                <input type="file" name="proposal_file" accept=".pdf,.doc,.docx" class="text-xs">
                <button type="submit" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg">
                    + Ajukan Proposal Baru
                </button>
            </form>
        @endif
    </div>

    @forelse($proker->proposals as $proposal)
        <div class="border border-slate-200 rounded-xl p-4 space-y-3">
            <div class="flex items-center justify-between text-xs">
                <div class="font-semibold text-slate-800">
                    Proposal Versi {{ $proposal->version }}
                    @if($proposal->file_url)
                        • <a href="{{ $proposal->file_url }}" target="_blank" class="text-indigo-600 underline">Unduh File</a>
                    @endif
                </div>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 capitalize">{{ $proposal->status }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                @foreach($proposal->approvalSteps as $step)
                    @php($unlocked = $step->isUnlocked())
                    <div class="p-3 rounded-lg border text-xs {{ $step->status === 'selesai' ? 'bg-emerald-50 border-emerald-200' : ($unlocked ? 'bg-white border-indigo-200' : 'bg-slate-50 border-slate-200 opacity-70') }}">
                        <div class="font-semibold text-slate-800">{{ $step->step_order }}. {{ $step->approver_role }}</div>
                        <div class="text-slate-500 capitalize mt-0.5">
                            Status: {{ $step->status }}
                            @if($step->signed_at)
                                ({{ $step->signed_at->format('d M Y') }})
                            @endif
                        </div>
                        @if($canEditProker && $step->status !== 'selesai' && $unlocked)
                            <form method="POST" action="{{ route('prokers.approval-steps.sign', $step) }}" class="mt-2 flex gap-1">
                                @csrf
                                <input type="hidden" name="status" value="selesai">
                                <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-medium">
                                    Selesai / TTD
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="text-center text-xs text-slate-400 py-4">Belum ada proposal diajukan.</div>
    @endforelse
</div>

<!-- 4. RAB & Laporan LPU/LPJ -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Pengajuan Dana / RAB -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <h2 class="font-semibold text-slate-900 text-sm">Pengajuan Dana (RAB)</h2>
        @if($canEditProker)
            <form method="POST" action="{{ route('prokers.budget-requests.store', $proker) }}" class="flex gap-2 text-xs">
                @csrf
                <select name="fund_source_id" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                    @foreach($fundSources as $src)
                        <option value="{{ $src->id }}">{{ $src->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <option value="draft">Draft</option>
                    <option value="diajukan">Diajukan</option>
                    <option value="disetujui">Disetujui</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg font-medium">+ RAB</button>
            </form>
        @endif

        @forelse($proker->budgetRequests as $req)
            <div class="border border-slate-200 rounded-lg p-3 space-y-2 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 font-semibold text-slate-800">
                    <span>{{ $req->fundSource?->name }}</span>
                    <div class="flex items-center gap-2">
                        <span>Total: Rp {{ number_format((float) $req->items->sum('total'), 0, ',', '.') }} ({{ ucfirst($req->status) }})</span>
                        @if($canEditProker)
                            <form method="POST" action="{{ route('prokers.budget-requests.destroy', $req) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2 py-0.5 border border-rose-200 text-rose-600 rounded hover:bg-rose-50 font-medium">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
                @if($canEditProker)
                    <form method="POST" action="{{ route('prokers.budget-items.store', $req) }}" class="grid grid-cols-4 gap-1.5">
                        @csrf
                        <input type="text" name="item_name" placeholder="Item" required class="rounded border border-slate-300 px-2 py-1">
                        <input type="number" name="qty" value="1" min="1" required class="rounded border border-slate-300 px-2 py-1">
                        <input type="hidden" name="unit" value="pcs">
                        <input type="number" name="unit_price" placeholder="Harga" required class="rounded border border-slate-300 px-2 py-1">
                        <button type="submit" class="bg-slate-800 text-white rounded px-2 py-1">+ Item</button>
                    </form>
                @endif
                <div class="divide-y divide-slate-100">
                    @foreach($req->items as $item)
                        <div class="py-1 flex justify-between">
                            <span>{{ $item->item_name }} ({{ $item->qty }} {{ $item->unit }} × Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }})</span>
                            <span class="font-medium">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="text-center text-xs text-slate-400 py-4">Belum ada pengajuan RAB.</div>
        @endforelse
    </div>

    <!-- Laporan LPU / LPJ -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div>
            <h2 class="font-semibold text-slate-900 text-sm">Laporan (LPU &amp; LPJ)</h2>
            <p class="text-xs text-slate-500">Saat LPJ berstatus <b>Diarsipkan</b>, Squad otomatis berstatus <b>Bubar</b> (Pasal 7.8).</p>
        </div>

        @if($canEditProker)
            <form method="POST" action="{{ route('prokers.reports.store', $proker) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                @csrf
                <select name="type" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <option value="LPU">LPU</option>
                    <option value="LPJ">LPJ</option>
                </select>
                <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <option value="belum_kumpul">Belum Kumpul</option>
                    <option value="dikumpulkan">Dikumpulkan</option>
                    <option value="revisi">Revisi</option>
                    <option value="diarsipkan">Diarsipkan</option>
                </select>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-3 py-1.5">
                    + Simpan Laporan
                </button>
            </form>
        @endif

        <div class="divide-y divide-slate-100 border-t border-slate-100">
            @forelse($proker->reports as $report)
                <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-semibold text-slate-800">{{ $report->type }}</span>
                        <span class="text-slate-500">• Tenggat: {{ $report->due_date?->format('d M Y') ?? '-' }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 capitalize ml-1">{{ $report->status }}</span>
                    </div>
                    @if($canEditProker)
                        <div class="flex items-center gap-2">
                            @if($report->status !== 'diarsipkan')
                                <form method="POST" action="{{ route('prokers.reports.status', $report) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="diarsipkan">
                                    <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-medium">
                                        Arsipkan
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('prokers.reports.destroy', $report) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 border border-rose-200 text-rose-600 rounded hover:bg-rose-50 font-medium">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="py-4 text-center text-xs text-slate-400">Belum ada laporan LPU/LPJ.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
