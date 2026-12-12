@extends('layouts.app')

@section('title', 'Seleksi Calon Anggota - Sistem Digital HMSI')
@section('header', 'Seleksi Calon Anggota')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-900 text-sm">Daftar Calon Anggota ({{ $currentPeriod?->name ?? '-' }})</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIM / nama..."
                       class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 w-40">
                <select name="preferred_division_id" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Divisi Pilihan</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}" @selected(request('preferred_division_id') == $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Status</option>
                    @foreach(['proses', 'diterima', 'ditolak'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="text-xs px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg">Cari</button>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($applications as $app)
                <div class="px-6 py-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-900">{{ $app->member->name }}</span>
                                <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-700 capitalize">
                                    Tahap: {{ $app->stage }}
                                </span>
                                @if($app->status === 'diterima')
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-700 font-medium">Diterima</span>
                                @elseif($app->status === 'ditolak')
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-rose-100 text-rose-700 font-medium">Ditolak</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-amber-100 text-amber-800 font-medium">Proses</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                NIM: {{ $app->member->nim }}
                                • Pilihan: <span class="font-medium text-slate-700">{{ $app->preferredDivision?->name ?? '-' }}</span>
                                @if($app->placedDivision)
                                    → Ditempatkan: <span class="font-semibold text-emerald-700">{{ $app->placedDivision->name }}</span>
                                @endif
                                • Skor: {{ $app->score ?? '-' }}
                                • Wawancara: {{ $app->interview_done ? 'Sudah' : 'Belum' }}
                            </div>
                        </div>

                        @can('manage-members')
                            @if(!$isArchiveReadOnly)
                                <form method="POST" action="{{ route('recruitments.destroy', $app) }}" onsubmit="return confirm('Hapus pendaftaran {{ $app->member->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 text-xs text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </div>

                    @can('manage-members')
                        @if(!$isArchiveReadOnly)
                            <details>
                                <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-700 select-none inline-block">
                                    Proses Seleksi & Penempatan Divisi
                                </summary>
                                <form method="POST" action="{{ route('recruitments.update', $app) }}" class="mt-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Divisi Pilihan</label>
                                        <select name="preferred_division_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            @foreach($divisions as $div)
                                                <option value="{{ $div->id }}" @selected($app->preferred_division_id === $div->id)>{{ $div->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Penempatan Divisi Terpilih</label>
                                        <select name="placed_division_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            <option value="">Sesuai Divisi Pilihan</option>
                                            @foreach($divisions as $div)
                                                <option value="{{ $div->id }}" @selected($app->placed_division_id === $div->id)>{{ $div->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Tahap Seleksi</label>
                                        <select name="stage" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            @foreach(['administrasi', 'wawancara', 'evaluasi', 'final'] as $stg)
                                                <option value="{{ $stg }}" @selected($app->stage === $stg)>{{ ucfirst($stg) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Skor (0-100)</label>
                                        <input type="number" step="0.01" min="0" max="100" name="score" value="{{ $app->score }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Status Keputusan</label>
                                        <select name="status" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            @foreach(['proses', 'diterima', 'ditolak'] as $st)
                                                <option value="{{ $st }}" @selected($app->status === $st)>{{ ucfirst($st) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="flex items-end pb-1.5">
                                        <label class="flex items-center gap-2 text-slate-700 font-medium">
                                            <input type="checkbox" name="interview_done" value="1" @checked($app->interview_done) class="rounded border-slate-300 text-indigo-600">
                                            Wawancara Selesai
                                        </label>
                                    </div>
                                    <div class="sm:col-span-3 flex items-center justify-between pt-1">
                                        <span class="text-slate-400">Jika status <b>Diterima</b>, otomatis masuk ke Pengurus di divisi terpilih.</span>
                                        <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition">
                                            Simpan Seleksi
                                        </button>
                                    </div>
                                </form>
                            </details>
                        @endif
                    @endcan
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada pendaftar calon anggota pada periode ini.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $applications->links() }}
        </div>
    </div>

    @can('manage-members')
        @if(!$isArchiveReadOnly)
            <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
                <h2 class="font-semibold text-slate-900 text-sm mb-4">Daftarkan Calon Anggota</h2>
                <form method="POST" action="{{ route('recruitments.store') }}" class="space-y-3 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">NIM</label>
                        <input type="text" name="nim" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">No. HP</label>
                            <input type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Angkatan</label>
                            <input type="number" name="angkatan" value="2025" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Status LKMM I</label>
                        <select name="lkmm1_status" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="belum">Belum</option>
                            <option value="proses">Proses</option>
                            <option value="lulus">Lulus</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Divisi Pilihan</label>
                        <select name="preferred_division_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                        Daftarkan Calon Anggota
                    </button>
                </form>
            </div>
        @endif
    @endcan
</div>
@endsection
