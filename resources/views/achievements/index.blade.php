@extends('layouts.app')

@section('title', 'Prestasi Anggota - Sistem Digital HMSI')
@section('header', 'Portofolio Prestasi Anggota')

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
    <div class="{{ $canManage ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-900 text-sm">Daftar Prestasi</h2>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($achievements as $ach)
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-slate-900">{{ $ach->title }}</span>
                            <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-50 text-indigo-700 capitalize">{{ str_replace('_', ' ', $ach->category) }}</span>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            Peraih: <b>{{ $ach->member?->name }}</b> ({{ $ach->member?->nim }})
                            • {{ $ach->achieved_at->format('d M Y') }}
                            @if($ach->cert_url)
                                • <a href="{{ $ach->cert_url }}" target="_blank" class="text-indigo-600 underline">Lihat Sertifikat</a>
                            @endif
                        </div>
                    </div>
                    @if($canManage)
                        <form method="POST" action="{{ route('achievements.destroy', $ach) }}" onsubmit="return confirm('Hapus prestasi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1 text-xs text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium">
                                Hapus
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada prestasi tercatat.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $achievements->links() }}
        </div>
    </div>

    @if($canManage)
        <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
            <h2 class="font-semibold text-slate-900 text-sm mb-4">Catat Prestasi Baru</h2>
            <form method="POST" action="{{ route('achievements.store') }}" enctype="multipart/form-data" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Anggota</label>
                    <select name="member_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach($memberships as $mp)
                            <option value="{{ $mp->member_id }}">{{ $mp->member->name }} ({{ $mp->member->nim }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Judul Prestasi</label>
                    <input type="text" name="title" required placeholder="Juara 1 Hackathon Nasional" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
                        <select name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="kompetisi">Kompetisi</option>
                            <option value="akademik">Akademik</option>
                            <option value="non_akademik">Non Akademik</option>
                            <option value="organisasi">Organisasi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal</label>
                        <input type="date" name="achieved_at" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Sertifikat (Opsional)</label>
                    <input type="file" name="cert_file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                    Simpan Prestasi
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
