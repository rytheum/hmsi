@extends('layouts.app')

@section('title', 'Pengaturan SOP - Sistem Digital HMSI')
@section('header', 'Pengaturan SOP Periode')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
        <h2 class="font-semibold text-slate-900 text-sm mb-1">Konfigurasi SOP Utama ({{ $currentPeriod?->name ?? '-' }})</h2>
        <p class="text-xs text-slate-500 mb-5">Parameter operasional sesuai Pasal 28.5 SOP HMSI.</p>

        <form method="POST" action="{{ route('settings.update') }}" class="space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Besaran Kas Bulanan (Rp)</label>
                <input type="number" name="kas_monthly_amount" value="{{ old('kas_monthly_amount', $settings['kas_monthly_amount']) }}"
                       @disabled($isArchiveReadOnly || !auth()->user()->can('manage-settings'))
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 disabled:bg-slate-100">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Tenggat LPJ Setelah Acara (Hari)</label>
                <input type="number" name="lpj_deadline_days" value="{{ old('lpj_deadline_days', $settings['lpj_deadline_days']) }}"
                       @disabled($isArchiveReadOnly || !auth()->user()->can('manage-settings'))
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 disabled:bg-slate-100">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Urutan Persetujuan Proposal (Pasal 10)</label>
                <textarea name="approval_order" rows="3"
                          @disabled($isArchiveReadOnly || !auth()->user()->can('manage-settings'))
                          class="w-full rounded-lg border border-slate-300 px-3.5 py-2 disabled:bg-slate-100">{{ old('approval_order', $settings['approval_order']) }}</textarea>
                <p class="text-xs text-slate-400 mt-1">Pisahkan dengan koma secara berurutan.</p>
            </div>

            @can('manage-settings')
                @if(!$isArchiveReadOnly)
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition">
                        Simpan Pengaturan SOP
                    </button>
                @endif
            @endcan
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit space-y-5">
        <div>
            <h2 class="font-semibold text-slate-900 text-sm mb-1">Parameter Tambahan Periode</h2>
            <p class="text-xs text-slate-500">Tambah, ubah, atau hapus parameter konfigurasi khusus periode ini.</p>
        </div>

        @can('manage-settings')
            @if(!$isArchiveReadOnly)
                <form method="POST" action="{{ route('settings.custom.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                    @csrf
                    <input type="text" name="key" placeholder="key_parameter" required class="rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    <input type="text" name="value" placeholder="Nilai parameter" class="rounded-lg border border-slate-300 px-3 py-2">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-3 py-2 transition">
                        Simpan Parameter
                    </button>
                </form>
            @endif
        @endcan

        <div class="divide-y divide-slate-100 border-t border-slate-100">
            @forelse($customSettings as $item)
                <div class="py-3 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="font-mono font-semibold text-slate-800">{{ $item->key }}</div>
                        <div class="text-slate-500 mt-0.5">{{ $item->value }}</div>
                    </div>
                    @can('manage-settings')
                        @if(!$isArchiveReadOnly)
                            <form method="POST" action="{{ route('settings.destroy', $item) }}" onsubmit="return confirm('Hapus parameter {{ $item->key }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:text-rose-700 font-medium">Hapus</button>
                            </form>
                        @endif
                    @endcan
                </div>
            @empty
                <div class="py-6 text-center text-xs text-slate-400">Belum ada parameter tambahan.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
