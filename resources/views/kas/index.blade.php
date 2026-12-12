@extends('layouts.app')

@section('title', 'Kas Anggota - Sistem Digital HMSI')
@section('header', 'Kas Anggota')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Total Terkumpul (Lunas)</div>
        <div class="text-xl font-bold text-emerald-700 mt-1">Rp {{ number_format((float) $summary['total_collected'], 0, ',', '.') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Tagihan Lunas</div>
        <div class="text-xl font-bold text-slate-900 mt-1">{{ $summary['lunas_count'] }} / {{ $summary['total_bills'] }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Menunggu Verifikasi</div>
        <div class="text-xl font-bold text-amber-600 mt-1">{{ $summary['pending_count'] }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Belum Bayar</div>
        <div class="text-xl font-bold text-rose-600 mt-1">{{ $summary['unpaid_count'] }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="{{ $canManage && !$isArchiveReadOnly ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-900 text-sm">
                {{ $canManage ? 'Daftar Tagihan Kas Pengurus' : 'Tagihan Kas Saya' }} ({{ $currentPeriod?->name ?? '-' }})
            </h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <input type="month" name="month" value="{{ request('month') }}" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                <select name="status" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Status</option>
                    <option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum Bayar</option>
                    <option value="menunggu_verifikasi" @selected(request('status') === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                    <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                </select>
                <button type="submit" class="text-xs px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg">Filter</button>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($bills as $bill)
                <div class="px-6 py-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-900">{{ $bill->member?->name }}</span>
                                <span class="text-xs font-mono text-slate-500">{{ $bill->month }}</span>
                                @if($bill->status === 'lunas')
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-700 font-medium">Lunas</span>
                                @elseif($bill->status === 'menunggu_verifikasi')
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-amber-100 text-amber-800 font-medium">Menunggu Verifikasi</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-rose-100 text-rose-700 font-medium">Belum Bayar</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                NIM: {{ $bill->member?->nim }}
                                • Nominal: <span class="font-semibold text-slate-700">Rp {{ number_format((float) $bill->amount, 0, ',', '.') }}</span>
                                • Jatuh Tempo: {{ $bill->due_date->format('d M Y') }}
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            @if($canManage && !$isArchiveReadOnly)
                                <form method="POST" action="{{ route('kas.bills.destroy', $bill) }}" onsubmit="return confirm('Hapus tagihan kas ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 text-xs text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if($bill->payments->isNotEmpty())
                        <div class="bg-slate-50 rounded-lg border border-slate-200 p-3 space-y-2 text-xs">
                            <div class="font-semibold text-slate-700">Riwayat Pembayaran:</div>
                            @foreach($bill->payments as $payment)
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        Dibayar {{ $payment->paid_at->format('d M Y') }}
                                        @if($payment->proof_url)
                                            • <a href="{{ $payment->proof_url }}" target="_blank" class="text-indigo-600 underline">Lihat Bukti</a>
                                        @endif
                                        @if($payment->verifier)
                                            • <span class="text-emerald-700 font-medium">Diverifikasi oleh {{ $payment->verifier->name }}</span>
                                        @endif
                                    </div>
                                    @if($canManage && !$isArchiveReadOnly && !$payment->verified_by)
                                        <form method="POST" action="{{ route('kas.payments.verify', $payment) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-medium transition">
                                                Verifikasi &amp; Catat ke Keuangan
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if(!$isArchiveReadOnly && $bill->status !== 'lunas')
                        <details>
                            <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-700 select-none inline-block">
                                Unggah Bukti Pembayaran
                            </summary>
                            <form method="POST" action="{{ route('kas.pay', $bill) }}" enctype="multipart/form-data" class="mt-2 p-3 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-2 items-end text-xs">
                                @csrf
                                <div>
                                    <label class="block font-medium text-slate-600 mb-1">Tanggal Bayar</label>
                                    <input type="date" name="paid_at" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                </div>
                                <div>
                                    <label class="block font-medium text-slate-600 mb-1">Bukti Transfer (JPG/PNG/PDF)</label>
                                    <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs">
                                </div>
                                <div>
                                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-1.5 px-3 rounded-lg transition">
                                        Kirim Bukti
                                    </button>
                                </div>
                            </form>
                        </details>
                    @endif

                    @if($canManage && !$isArchiveReadOnly)
                        <details>
                            <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-slate-700 select-none inline-block">
                                Edit Tagihan
                            </summary>
                            <form method="POST" action="{{ route('kas.bills.update', $bill) }}" class="mt-2 p-3 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-4 gap-2 items-end text-xs">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="block font-medium text-slate-600 mb-1">Nominal</label>
                                    <input type="number" name="amount" value="{{ (int) $bill->amount }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                </div>
                                <div>
                                    <label class="block font-medium text-slate-600 mb-1">Jatuh Tempo</label>
                                    <input type="date" name="due_date" value="{{ $bill->due_date->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                </div>
                                <div>
                                    <label class="block font-medium text-slate-600 mb-1">Status</label>
                                    <select name="status" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                        <option value="belum_bayar" @selected($bill->status === 'belum_bayar')>Belum Bayar</option>
                                        <option value="menunggu_verifikasi" @selected($bill->status === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                                        <option value="lunas" @selected($bill->status === 'lunas')>Lunas</option>
                                    </select>
                                </div>
                                <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-medium py-1.5 px-3 rounded-lg transition">
                                    Simpan
                                </button>
                            </form>
                        </details>
                    @endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada tagihan kas pada periode ini.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $bills->links() }}
        </div>
    </div>

    @if($canManage && !$isArchiveReadOnly)
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-900 text-sm mb-1">Generate Tagihan Bulanan</h2>
                <p class="text-xs text-slate-500 mb-4">Buat tagihan kas otomatis untuk seluruh pengurus aktif periode ini.</p>
                <form method="POST" action="{{ route('kas.generate') }}" class="space-y-3 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Bulan (YYYY-MM)</label>
                        <input type="month" name="month" value="{{ now()->format('Y-m') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nominal (Default SOP: Rp {{ number_format((float) $defaultAmount, 0, ',', '.') }})</label>
                        <input type="number" name="amount" value="{{ $defaultAmount }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jatuh Tempo</label>
                        <input type="date" name="due_date" value="{{ now()->endOfMonth()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                        Generate Tagihan Massal
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6">
                <h2 class="font-semibold text-slate-900 text-sm mb-4">Tambah Tagihan Individu</h2>
                <form method="POST" action="{{ route('kas.bills.store') }}" class="space-y-3 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Pengurus</label>
                        <select name="member_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            @foreach($activeMembers as $mp)
                                <option value="{{ $mp->member_id }}">{{ $mp->member->name }} ({{ $mp->member->nim }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Bulan</label>
                            <input type="month" name="month" value="{{ now()->format('Y-m') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nominal</label>
                            <input type="number" name="amount" value="{{ $defaultAmount }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jatuh Tempo</label>
                        <input type="date" name="due_date" value="{{ now()->endOfMonth()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-medium py-2 rounded-lg transition">
                        Simpan Tagihan
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
