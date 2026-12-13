@extends('layouts.app')

@section('title', 'Persuratan - Sistem Digital HMSI')
@section('header', 'Persuratan Organisasi')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @php
        $canManageLetters = !$isArchiveReadOnly && auth()->user()->hasRoleInPeriod($currentPeriod, [
            \App\Enums\MemberRole::Ketua,
            \App\Enums\MemberRole::Wakil,
            \App\Enums\MemberRole::Sekretaris,
            \App\Enums\MemberRole::Koordinator,
        ]);
    @endphp

    <div class="{{ $canManageLetters ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-900 text-sm">Daftar Surat ({{ $currentPeriod?->name ?? '-' }})</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <select name="type" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Jenis</option>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Status</option>
                    @foreach(['draft', 'diajukan', 'disetujui', 'terbit', 'ditolak'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($letters as $letter)
                <div class="px-6 py-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded">
                                    {{ $letter->number }}
                                </span>
                                <span class="font-medium text-slate-900">{{ $letter->subject }}</span>
                                <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-700 capitalize">{{ $letter->status }}</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                {{ $letter->typeLabel() }}
                                • Tujuan: <span class="text-slate-700 font-medium">{{ $letter->destination }}</span>
                                @if($letter->proker)
                                    • Proker: {{ $letter->proker->name }}
                                @endif
                                @if($letter->file_url)
                                    • <a href="{{ $letter->file_url }}" target="_blank" class="text-indigo-600 underline">Unduh Surat</a>
                                @endif
                            </div>
                        </div>

                        @if($canManageLetters)
                            <form method="POST" action="{{ route('letters.destroy', $letter) }}" onsubmit="return confirm('Hapus surat {{ $letter->number }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1 text-xs text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>

                    @if($canManageLetters)
                        <details>
                            <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-700 select-none inline-block">
                                Edit Surat
                            </summary>
                            <form method="POST" action="{{ route('letters.update', $letter) }}" class="mt-2 p-3 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                                @csrf
                                @method('PUT')
                                <input type="text" name="number" value="{{ $letter->number }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-mono">
                                <select name="type" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    @foreach($types as $key => $label)
                                        <option value="{{ $key }}" @selected($letter->type === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    @foreach(['draft', 'diajukan', 'disetujui', 'terbit', 'ditolak'] as $st)
                                        <option value="{{ $st }}" @selected($letter->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="destination" value="{{ $letter->destination }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                <input type="text" name="subject" value="{{ $letter->subject }}" required class="sm:col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                <div class="sm:col-span-3 flex justify-end">
                                    <button type="submit" class="px-4 py-1.5 bg-indigo-600 text-white font-medium rounded-lg">Simpan</button>
                                </div>
                            </form>
                        </details>
                    @endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada surat tercatat pada periode ini.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $letters->links() }}
        </div>
    </div>

    @if($canManageLetters)
        <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
            <h2 class="font-semibold text-slate-900 text-sm mb-4">Buat Surat Baru</h2>
            <form method="POST" action="{{ route('letters.store') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nomor Surat (kosongkan untuk otomatis)</label>
                    <input type="text" name="number" placeholder="001/HMSI/12/2026" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Surat</label>
                    <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Terkait Proker (Opsional)</label>
                    <select name="proker_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Umum / Non-Proker</option>
                        @foreach($prokers as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tujuan</label>
                    <input type="text" name="destination" required placeholder="Contoh: UAA / TU FTC" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Perihal</label>
                    <input type="text" name="subject" required placeholder="Permohonan Peminjaman Ruangan" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="draft">Draft</option>
                        <option value="diajukan">Diajukan</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="terbit">Terbit</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">File Surat (Opsional)</label>
                    <input type="file" name="letter_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full text-xs">
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                    Simpan Surat
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
