@extends('layouts.app')

@section('title', 'Audit Log - Sistem Digital HMSI')
@section('header', 'Audit Log Sistem')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-semibold text-slate-900 text-sm">Riwayat Perubahan Data</h2>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" class="flex gap-2">
                <select name="entity" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Entitas</option>
                    @foreach($entities as $entity)
                        <option value="{{ $entity }}" @selected(request('entity') === $entity)>{{ $entity }}</option>
                    @endforeach
                </select>
                <select name="action" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Aksi</option>
                    @foreach(['created' => 'Tambah', 'updated' => 'Ubah', 'deleted' => 'Hapus', 'login' => 'Login'] as $act => $lbl)
                        <option value="{{ $act }}" @selected(request('action') === $act)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </form>
            @if($logs->total() > 0)
                <form method="POST" action="{{ route('audit-logs.clear') }}" data-confirm="Bersihkan seluruh riwayat audit log?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50">
                        Bersihkan Log
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                <tr>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Pelaku</th>
                    <th class="px-5 py-3">Aksi</th>
                    <th class="px-5 py-3">Data</th>
                    <th class="px-5 py-3">Ringkasan Perubahan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr class="align-top">
                        <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">
                            <div>{{ $log->changed_at?->format('d M Y') }}</div>
                            <div class="text-slate-400">{{ $log->changed_at?->format('H:i:s') }}</div>
                        </td>
                        <td class="px-5 py-3 font-medium text-slate-800 whitespace-nowrap">
                            {{ $log->actor?->name ?? 'Sistem' }}
                            @if($log->actor?->nim)
                                <div class="text-xs font-normal text-slate-400">{{ $log->actor->nim }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 text-xs rounded-full border font-medium {{ $log->actionBadgeClass() }}">
                                {{ $log->actionLabel() }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-xs whitespace-nowrap">
                            <span class="font-medium text-slate-800">{{ $log->entityLabel() }}</span>
                            @if($log->entity_id)
                                <span class="text-slate-400">#{{ $log->entity_id }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3">
                            @php($changes = $log->formattedChanges())
                            @if(empty($changes))
                                <span class="text-xs text-slate-400">-</span>
                            @else
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($changes as $item)
                                        <div class="text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1">
                                            <span class="font-medium text-slate-700">{{ $item['field'] }}:</span>
                                            @if($log->action === 'updated')
                                                <span class="text-rose-600 line-through">{{ $item['old'] }}</span>
                                                <span class="text-slate-400 mx-0.5">&rarr;</span>
                                                <span class="text-emerald-700 font-medium">{{ $item['new'] }}</span>
                                            @elseif($log->action === 'deleted')
                                                <span class="text-rose-700">{{ $item['old'] }}</span>
                                            @else
                                                <span class="text-slate-700">{{ $item['new'] }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada log audit.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3 border-t border-slate-100">
        {{ $logs->links() }}
    </div>
</div>
@endsection
