@extends('layouts.app')

@section('title', 'Arsip Dokumen - Sistem Digital HMSI')
@section('header', 'Arsip Dokumen Terpusat')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @php
        $canManageDocs = !$isArchiveReadOnly && auth()->user()->hasRoleInPeriod($currentPeriod, [
            \App\Enums\MemberRole::Ketua,
            \App\Enums\MemberRole::Wakil,
            \App\Enums\MemberRole::Sekretaris,
            \App\Enums\MemberRole::Bendahara,
            \App\Enums\MemberRole::Koordinator,
        ]);
    @endphp

    <div class="{{ $canManageDocs ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-900 text-sm">Repositori Dokumen ({{ $currentPeriod?->name ?? '-' }})</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <select name="category" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="proker_id" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Proker</option>
                    @foreach($prokers as $p)
                        <option value="{{ $p->id }}" @selected(request('proker_id') == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($documents as $doc)
                <div class="px-6 py-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-50 text-indigo-700 font-medium">
                                    {{ $doc->categoryLabel() }}
                                </span>
                                <span class="font-medium text-slate-900">{{ $doc->title }}</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                Diunggah {{ $doc->uploaded_at?->format('d M Y H:i') }}
                                @if($doc->uploader)
                                    oleh {{ $doc->uploader->name }}
                                @endif
                                @if($doc->proker)
                                    • Proker: {{ $doc->proker->name }}
                                @endif
                                • <a href="{{ $doc->file_url }}" target="_blank" class="text-indigo-600 underline font-medium">Unduh Dokumen</a>
                            </div>
                        </div>

                        @if($canManageDocs)
                            <form method="POST" action="{{ route('documents.destroy', $doc) }}" onsubmit="return confirm('Hapus dokumen ini dari arsip?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1 text-xs text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>

                    @if($canManageDocs)
                        <details>
                            <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-700 select-none inline-block">
                                Edit Metadata
                            </summary>
                            <form method="POST" action="{{ route('documents.update', $doc) }}" class="mt-2 p-3 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                                @csrf
                                @method('PUT')
                                <input type="text" name="title" value="{{ $doc->title }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                <select name="category" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    @foreach($categories as $key => $label)
                                        <option value="{{ $key }}" @selected($doc->category === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="bg-indigo-600 text-white font-medium rounded-lg px-3 py-1.5">Simpan</button>
                            </form>
                        </details>
                    @endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada dokumen diarsipkan pada periode ini.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $documents->links() }}
        </div>
    </div>

    @if($canManageDocs)
        <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
            <h2 class="font-semibold text-slate-900 text-sm mb-4">Unggah Dokumen Arsip</h2>
            <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Judul Dokumen</label>
                    <input type="text" name="title" required placeholder="Contoh: LPJ Seminar Nasional" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Kategori (Pasal 24, 26)</label>
                    <select name="category" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Terkait Proker (Opsional)</label>
                    <select name="proker_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Arsip Umum Periode</option>
                        @foreach($prokers as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">File Dokumen</label>
                    <input type="file" name="document_file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip" class="w-full text-xs">
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                    Arsipkan Dokumen
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
