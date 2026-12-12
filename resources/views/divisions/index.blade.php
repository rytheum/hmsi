@extends('layouts.app')

@section('title', 'Divisi - Sistem Digital HMSI')
@section('header', 'Divisi Organisasi')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-900 text-sm">Daftar Divisi</h2>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($divisions as $division)
                <div class="px-6 py-4 space-y-3">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <div class="font-medium text-slate-900">{{ $division->name }}</div>
                            <div class="text-xs text-slate-500">{{ $division->member_periods_count }} riwayat penempatan pengurus</div>
                        </div>
                        @can('manage-periods')
                            @if(!$isArchiveReadOnly)
                                <form method="POST" action="{{ route('divisions.destroy', $division) }}" onsubmit="return confirm('Hapus divisi {{ $division->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 text-xs text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </div>

                    @can('manage-periods')
                        @if(!$isArchiveReadOnly)
                            <details>
                                <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-700 select-none inline-block">
                                    Edit Nama Divisi
                                </summary>
                                <form method="POST" action="{{ route('divisions.update', $division) }}" class="mt-2 flex gap-2 items-center text-xs">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $division->name }}" required class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5">
                                    <button type="submit" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition">
                                        Simpan
                                    </button>
                                </form>
                            </details>
                        @endif
                    @endcan
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada divisi.</div>
            @endforelse
        </div>
    </div>

    @can('manage-periods')
        @if(!$isArchiveReadOnly)
            <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
                <h2 class="font-semibold text-slate-900 text-sm mb-4">Tambah Divisi</h2>
                <form method="POST" action="{{ route('divisions.store') }}" class="space-y-3 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Divisi</label>
                        <input type="text" name="name" required placeholder="Contoh: Ristek" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                        Simpan Divisi
                    </button>
                </form>
            </div>
        @endif
    @endcan
</div>
@endsection
