@extends('layouts.app')

@section('title', 'Keuangan & Saldo - Sistem Digital HMSI')
@section('header', 'Keuangan & Saldo')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-medium text-slate-500">Total Pemasukan ({{ $currentPeriod?->name ?? '-' }})</div>
        <div class="text-2xl font-bold text-emerald-700 mt-1">Rp {{ number_format((float) $totalIn, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-medium text-slate-500">Total Pengeluaran</div>
        <div class="text-2xl font-bold text-rose-600 mt-1">Rp {{ number_format((float) $totalOut, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="text-xs font-medium text-slate-500">Saldo Akhir Periode</div>
        <div class="text-2xl font-bold text-slate-900 mt-1">Rp {{ number_format((float) $balance, 0, ',', '.') }}</div>
    </div>
</div>

<!-- Saldo per Sumber Dana -->
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <h2 class="font-semibold text-slate-900 text-sm mb-3">Ringkasan per Sumber Dana (Pasal 11)</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        @foreach($sourceBalances as $sb)
            <div class="rounded-lg border border-slate-200 p-3 bg-slate-50">
                <div class="text-xs font-semibold text-slate-800">{{ $sb['source']->name }}</div>
                <div class="text-[11px] text-slate-400">{{ $sb['source']->typeLabel() }}</div>
                <div class="text-sm font-bold text-slate-900 mt-2">Rp {{ number_format((float) $sb['balance'], 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Buku Transaksi -->
    <div class="{{ auth()->user()->can('manage-finance') && !$isArchiveReadOnly ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-900 text-sm">Buku Transaksi Keuangan</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <select name="fund_source_id" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Sumber Dana</option>
                    @foreach($fundSources as $src)
                        <option value="{{ $src->id }}" @selected(request('fund_source_id') == $src->id)>{{ $src->name }}</option>
                    @endforeach
                </select>
                <select name="direction" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Arus</option>
                    <option value="masuk" @selected(request('direction') === 'masuk')>Masuk</option>
                    <option value="keluar" @selected(request('direction') === 'keluar')>Keluar</option>
                </select>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($transactions as $trx)
                <div class="px-6 py-4 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 text-xs rounded-full font-medium {{ $trx->direction === 'masuk' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $trx->direction === 'masuk' ? 'Masuk' : 'Keluar' }}
                                </span>
                                <span class="font-semibold text-slate-900">
                                    Rp {{ number_format((float) $trx->amount, 0, ',', '.') }}
                                </span>
                                <span class="text-xs text-slate-500">• {{ $trx->fundSource?->name }}</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                {{ $trx->trx_date->format('d M Y') }}
                                @if($trx->description)
                                    • {{ $trx->description }}
                                @endif
                                @if($trx->proof_url)
                                    • <a href="{{ $trx->proof_url }}" target="_blank" class="text-indigo-600 underline">Bukti</a>
                                @endif
                                @if($trx->creator)
                                    • dicatat oleh {{ $trx->creator->name }}
                                @endif
                            </div>
                        </div>

                        @can('manage-finance')
                            @if(!$isArchiveReadOnly)
                                <form method="POST" action="{{ route('finance.transactions.destroy', $trx) }}" onsubmit="return confirm('Hapus transaksi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 text-xs text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </div>

                    @can('manage-finance')
                        @if(!$isArchiveReadOnly)
                            <details>
                                <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-700 select-none inline-block">
                                    Edit Transaksi
                                </summary>
                                <form method="POST" action="{{ route('finance.transactions.update', $trx) }}" class="mt-2 p-3 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-4 gap-2 text-xs items-end">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Sumber Dana</label>
                                        <select name="fund_source_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            @foreach($fundSources as $src)
                                                <option value="{{ $src->id }}" @selected($trx->fund_source_id === $src->id)>{{ $src->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Arus</label>
                                        <select name="direction" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            <option value="masuk" @selected($trx->direction === 'masuk')>Masuk</option>
                                            <option value="keluar" @selected($trx->direction === 'keluar')>Keluar</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Nominal</label>
                                        <input type="number" step="0.01" name="amount" value="{{ $trx->amount }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Tanggal</label>
                                        <input type="date" name="trx_date" value="{{ $trx->trx_date->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block font-medium text-slate-600 mb-1">Keterangan</label>
                                        <input type="text" name="description" value="{{ $trx->description }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    </div>
                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-1.5 px-3 rounded-lg transition">
                                        Simpan
                                    </button>
                                </form>
                            </details>
                        @endif
                    @endcan
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada transaksi keuangan tercatat.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $transactions->links() }}
        </div>
    </div>

    @can('manage-finance')
        @if(!$isArchiveReadOnly)
            <div class="space-y-6">
                <div class="bg-white rounded-xl border border-slate-200 p-6">
                    <h2 class="font-semibold text-slate-900 text-sm mb-4">Catat Transaksi Baru</h2>
                    <form method="POST" action="{{ route('finance.transactions.store') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Sumber Dana</label>
                            <select name="fund_source_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                @foreach($fundSources as $src)
                                    <option value="{{ $src->id }}">{{ $src->name }} ({{ $src->typeLabel() }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Arus</label>
                                <select name="direction" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    <option value="masuk">Pemasukan</option>
                                    <option value="keluar">Pengeluaran</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal</label>
                                <input type="date" name="trx_date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nominal (Rp)</label>
                            <input type="number" step="0.01" min="1" name="amount" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Keterangan</label>
                            <input type="text" name="description" placeholder="Contoh: Dana LK Prodi untuk Seminar" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Bukti Transaksi (Opsional)</label>
                            <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs">
                        </div>
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                            Simpan Transaksi
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-6">
                    <h2 class="font-semibold text-slate-900 text-sm mb-3">Kelola Sumber Dana</h2>
                    <form method="POST" action="{{ route('finance.fund-sources.store') }}" class="space-y-2 text-xs mb-4">
                        @csrf
                        <input type="text" name="name" placeholder="Nama sumber dana baru" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <div class="flex gap-2">
                            <select name="type" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-2">
                                @foreach($fundTypes as $type => $label)
                                    <option value="{{ $type }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-medium rounded-lg transition">
                                Tambah
                            </button>
                        </div>
                    </form>
                    <div class="divide-y divide-slate-100 border-t border-slate-100">
                        @foreach($fundSources as $src)
                            <div class="py-2 flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-medium text-slate-800">{{ $src->name }}</span>
                                    <span class="text-slate-400">({{ $src->typeLabel() }})</span>
                                </div>
                                <form method="POST" action="{{ route('finance.fund-sources.destroy', $src) }}" onsubmit="return confirm('Hapus sumber dana ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-700">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    @endcan
</div>
@endsection
