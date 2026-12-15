@extends('layouts.app')

@section('title', 'Aspirasi & Laporan - Sistem Digital HMSI')
@section('header', 'Aspirasi & Laporan Pelanggaran')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-900 text-sm">
                {{ $canManage ? 'Kotak Masuk Aspirasi & Laporan' : 'Aspirasi & Laporan Saya' }}
            </h2>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($feedbacks as $fb)
                <div class="px-6 py-4 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-2 py-0.5 rounded-full font-medium {{ $fb->type === 'laporan_pelanggaran' ? 'bg-rose-100 text-rose-700' : 'bg-sky-100 text-sky-700' }}">
                                {{ $fb->type === 'laporan_pelanggaran' ? 'Laporan Pelanggaran' : 'Aspirasi' }}
                            </span>
                            <span class="text-slate-500">
                                Pengirim:
                                @if($fb->is_anonymous)
                                    <b>Anonim</b>
                                @else
                                    <b>{{ $fb->reporter?->name ?? '-' }}</b>
                                @endif
                            </span>
                        </div>
                        <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-700 capitalize">{{ $fb->status }}</span>
                    </div>
                    <p class="text-sm text-slate-700">{{ $fb->content }}</p>

                    @if($canManage && !$isArchiveReadOnly)
                        <div class="flex items-center gap-2 pt-1 text-xs">
                            <form method="POST" action="{{ route('feedbacks.status', $fb) }}">
                                @csrf
                                @method('PATCH')
                                <select name="status" onchange="this.form.submit()" class="rounded border border-slate-300 px-2 py-1">
                                    @foreach(['baru', 'ditinjau', 'selesai'] as $st)
                                        <option value="{{ $st }}" @selected($fb->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </form>
                            @if($fb->status === 'selesai')
                                <form method="POST" action="{{ route('feedbacks.destroy', $fb) }}" data-confirm="Hapus aspirasi/laporan ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 border border-rose-200 text-rose-600 rounded hover:bg-rose-50 font-medium">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada aspirasi atau laporan.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $feedbacks->links() }}
        </div>
    </div>

    @if(!$isArchiveReadOnly)
        <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
            <h2 class="font-semibold text-slate-900 text-sm mb-4">Kirim Aspirasi / Laporan</h2>
            <form method="POST" action="{{ route('feedbacks.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Jenis</label>
                    <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="aspirasi">Aspirasi</option>
                        <option value="laporan_pelanggaran">Laporan Pelanggaran</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Isi Pesan</label>
                    <textarea name="content" rows="4" required placeholder="Tuliskan aspirasi atau laporan..." class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="is_anonymous" value="1" class="rounded border-slate-300 text-indigo-600">
                    Kirim sebagai Anonim (Identitas dilindungi Pasal 23)
                </label>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                    Kirim
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
