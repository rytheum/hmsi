@extends('layouts.app')

@section('title', 'Inventaris - Sistem Digital HMSI')
@section('header', 'Inventaris & Peminjaman Logistik')

@section('content')
@php
    $canManage = !$isArchiveReadOnly && auth()->user()->hasRoleInPeriod($currentPeriod, [
        \App\Enums\MemberRole::Ketua,
        \App\Enums\MemberRole::Wakil,
        \App\Enums\MemberRole::Sekretaris,
        \App\Enums\MemberRole::Koordinator,
    ]);
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Daftar Barang -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4 h-fit">
        <h2 class="font-semibold text-slate-900 text-sm">Daftar Barang Inventaris</h2>

        @if($canManage)
            <form method="POST" action="{{ route('inventory.items.store') }}" class="space-y-2 text-xs">
                @csrf
                <input type="text" name="name" placeholder="Nama barang (misal: Proyektor)" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="qty" value="1" min="1" required class="rounded-lg border border-slate-300 px-3 py-2">
                    <select name="condition" class="rounded-lg border border-slate-300 px-2.5 py-2">
                        <option value="baik">Baik</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                        <option value="rusak_berat">Rusak Berat</option>
                    </select>
                </div>
                <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-medium py-2 rounded-lg">
                    + Tambah Barang
                </button>
            </form>
        @endif

        <div class="divide-y divide-slate-100 border-t border-slate-100 text-xs">
            @forelse($items as $item)
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <div>
                        <div class="font-semibold text-slate-800">{{ $item->name }}</div>
                        <div class="text-slate-500">
                            Stok: {{ $item->qty }} • Dipinjam: {{ $item->active_loans_count }} • Kondisi: {{ str_replace('_', ' ', $item->condition) }}
                        </div>
                    </div>
                    @if($canManage)
                        <form method="POST" action="{{ route('inventory.items.destroy', $item) }}" onsubmit="return confirm('Hapus barang ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:text-rose-700 font-medium">Hapus</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="py-4 text-center text-slate-400">Belum ada barang inventaris.</div>
            @endforelse
        </div>
    </div>

    <!-- Peminjaman -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-900 text-sm">Riwayat &amp; Peminjaman Aktif</h2>
        </div>

        @if($canManage && $items->isNotEmpty())
            <form method="POST" action="{{ route('inventory.loans.store') }}" class="p-4 bg-slate-50 border-b border-slate-200 grid grid-cols-1 sm:grid-cols-5 gap-2 text-xs">
                @csrf
                <select name="item_id" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    @foreach($items as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
                <select name="member_id" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    @foreach($memberships as $mp)
                        <option value="{{ $mp->member_id }}">{{ $mp->member->name }}</option>
                    @endforeach
                </select>
                <select name="proker_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    <option value="">Umum / Non-Proker</option>
                    @foreach($prokers as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="loaned_at" value="{{ now()->format('Y-m-d') }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-3 py-1.5">
                    + Pinjamkan
                </button>
            </form>
        @endif

        <div class="divide-y divide-slate-100">
            @forelse($loans as $loan)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 text-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-slate-900 text-sm">{{ $loan->item?->name }}</span>
                            <span class="px-2 py-0.5 rounded-full font-medium {{ $loan->status === 'dipinjam' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ ucfirst($loan->status) }}
                            </span>
                        </div>
                        <div class="text-slate-500 mt-1">
                            Peminjam: <b>{{ $loan->member?->name }}</b>
                            @if($loan->proker)
                                • Proker: {{ $loan->proker->name }}
                            @endif
                            • Dipinjam: {{ $loan->loaned_at->format('d M Y') }}
                            @if($loan->returned_at)
                                • Dikembalikan: {{ $loan->returned_at->format('d M Y') }}
                            @endif
                        </div>
                    </div>
                    @if($canManage)
                        <div class="flex items-center gap-2">
                            @if($loan->status === 'dipinjam')
                                <form method="POST" action="{{ route('inventory.loans.return', $loan) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-medium">
                                        Kembalikan
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('inventory.loans.destroy', $loan) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 border border-rose-200 text-rose-600 rounded-lg font-medium hover:bg-rose-50">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada riwayat peminjaman barang.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $loans->links() }}
        </div>
    </div>
</div>
@endsection
