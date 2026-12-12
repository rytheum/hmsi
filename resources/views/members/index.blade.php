@extends('layouts.app')

@section('title', 'Anggota & Pengurus - Sistem Digital HMSI')
@section('header', 'Anggota & Pengurus')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-900 text-sm">Daftar Pengurus ({{ $currentPeriod?->name ?? '-' }})</h2>
            <form method="GET" class="flex flex-wrap gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIM / nama..."
                       class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 w-40">
                <select name="division_id" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Divisi</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}" @selected(request('division_id') == $div->id)>{{ $div->name }}</option>
                    @endforeach
                </select>
                <select name="role" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Semua Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="text-xs px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg">Cari</button>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($memberships as $item)
                <div class="px-6 py-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-900">{{ $item->member->name }}</span>
                                <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-50 text-indigo-700 font-medium">
                                    {{ $item->role->label() }}
                                </span>
                                <span class="px-2 py-0.5 text-xs rounded-full {{ $item->status === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                NIM: {{ $item->member->nim }} • {{ $item->division?->name ?? 'BPH / Non-Divisi' }} ({{ $item->position ?? '-' }}) • Angkatan {{ $item->member->angkatan ?? '-' }} • LKMM I: <span class="capitalize">{{ $item->member->lkmm1_status }}</span>
                            </div>
                        </div>

                        @can('manage-members')
                            @if(!$isArchiveReadOnly && $item->member_id !== auth()->id())
                                <form method="POST" action="{{ route('members.destroy', $item) }}" onsubmit="return confirm('Keluarkan {{ $item->member->name }} dari periode ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 text-xs text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg font-medium">
                                        Keluarkan
                                    </button>
                                </form>
                            @endif
                        @endcan
                    </div>

                    @can('manage-members')
                        @if(!$isArchiveReadOnly)
                            <details>
                                <summary class="cursor-pointer text-xs font-medium text-indigo-600 hover:text-indigo-700 select-none inline-block">
                                    Edit Data & Jabatan
                                </summary>
                                <form method="POST" action="{{ route('members.update', $item) }}" class="mt-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                                    @csrf
                                    @method('PUT')
                                    <div class="sm:col-span-2">
                                        <label class="block font-medium text-slate-600 mb-1">Nama Lengkap</label>
                                        <input type="text" name="name" value="{{ $item->member->name }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">No. HP</label>
                                        <input type="text" name="phone" value="{{ $item->member->phone }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Angkatan</label>
                                        <input type="number" name="angkatan" value="{{ $item->member->angkatan }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">LKMM I</label>
                                        <select name="lkmm1_status" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            @foreach(['belum', 'proses', 'lulus'] as $st)
                                                <option value="{{ $st }}" @selected($item->member->lkmm1_status === $st)>{{ ucfirst($st) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Divisi</label>
                                        <select name="division_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            <option value="">BPH / Non-Divisi</option>
                                            @foreach($divisions as $div)
                                                <option value="{{ $div->id }}" @selected($item->division_id === $div->id)>{{ $div->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Jabatan</label>
                                        <input type="text" name="position" value="{{ $item->position }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Role</label>
                                        <select name="role" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            @foreach($roles as $role)
                                                <option value="{{ $role->value }}" @selected($item->role === $role)>{{ $role->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-600 mb-1">Status</label>
                                        <select name="status" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            @foreach(['aktif', 'nonaktif', 'demisioner'] as $st)
                                                <option value="{{ $st }}" @selected($item->status === $st)>{{ ucfirst($st) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-3 flex items-end justify-end">
                                        <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition">
                                            Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
                            </details>
                        @endif
                    @endcan
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada pengurus pada periode ini.</div>
            @endforelse
        </div>

        <div class="px-5 py-3 border-t border-slate-100">
            {{ $memberships->links() }}
        </div>
    </div>

    @can('manage-members')
        @if(!$isArchiveReadOnly)
            <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
                <h2 class="font-semibold text-slate-900 text-sm mb-4">Tambah / Tempatkan Pengurus</h2>
                <form method="POST" action="{{ route('members.store') }}" class="space-y-3 text-sm">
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
                            <input type="number" name="angkatan" value="2024" class="w-full rounded-lg border border-slate-300 px-3 py-2">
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
                        <label class="block text-xs font-medium text-slate-600 mb-1">Divisi</label>
                        <select name="division_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">BPH / Non-Divisi</option>
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}">{{ $div->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Jabatan</label>
                            <input type="text" name="position" placeholder="Staf Ahli" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Role Hak Akses</label>
                            <select name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                @foreach($roles as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Password Awal (opsional, default NIM)</label>
                        <input type="password" name="password" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2.5 rounded-lg transition">
                        Simpan Pengurus
                    </button>
                </form>
            </div>
        @endif
    @endcan
</div>
@endsection
