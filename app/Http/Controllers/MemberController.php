<?php

namespace App\Http\Controllers;

use App\Enums\MemberRole;
use App\Models\Division;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $divisions = Division::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->orderBy('name')
            ->get();
        $roles = MemberRole::cases();
        $search = trim((string) $request->query('q', ''));

        $memberships = MemberPeriod::query()
            ->with(['member', 'division'])
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('member', function ($mq) use ($search) {
                    $mq->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('division_id'), fn ($q) => $q->where('division_id', $request->integer('division_id')))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->string('role')))
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('members.index', compact('memberships', 'divisions', 'roles', 'search'));
    }

    public function store(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'angkatan' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'lkmm1_status' => ['required', Rule::in(['belum', 'proses', 'lulus'])],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::enum(MemberRole::class)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($data, $period) {
            $member = Member::query()->where('nim', $data['nim'])->first();

            if (! $member) {
                $member = Member::create([
                    'nim' => $data['nim'],
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? null,
                    'angkatan' => $data['angkatan'] ?? null,
                    'lkmm1_status' => $data['lkmm1_status'],
                    'password' => ! empty($data['password']) ? $data['password'] : $data['nim'],
                ]);
            }

            MemberPeriod::query()->updateOrCreate(
                [
                    'member_id' => $member->id,
                    'period_id' => $period->id,
                ],
                [
                    'division_id' => $data['division_id'] ?? null,
                    'position' => $data['position'] ?? null,
                    'role' => $data['role'],
                    'status' => 'aktif',
                ]
            );
        });

        return back()->with('success', 'Anggota berhasil ditambahkan ke periode aktif.');
    }

    public function update(Request $request, MemberPeriod $memberPeriod): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'angkatan' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'lkmm1_status' => ['required', Rule::in(['belum', 'proses', 'lulus'])],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::enum(MemberRole::class)],
            'status' => ['required', Rule::in(['aktif', 'nonaktif', 'demisioner'])],
        ]);

        $changed = false;
        DB::transaction(function () use ($data, $memberPeriod, &$changed) {
            $memberPeriod->member->fill([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'angkatan' => $data['angkatan'] ?? null,
                'lkmm1_status' => $data['lkmm1_status'],
            ]);

            $memberPeriod->fill([
                'division_id' => $data['division_id'] ?? null,
                'position' => $data['position'] ?? null,
                'role' => $data['role'],
                'status' => $data['status'],
            ]);

            if (! $memberPeriod->member->isDirty() && ! $memberPeriod->isDirty()) {
                return;
            }

            $changed = true;
            $memberPeriod->member->save();
            $memberPeriod->save();
        });

        if (! $changed) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        return back()->with('success', 'Data anggota dan kepengurusan berhasil diperbarui.');
    }

    public function destroy(Request $request, MemberPeriod $memberPeriod): RedirectResponse
    {
        if ($memberPeriod->member_id === $request->user()->id) {
            return back()->withErrors(['member' => 'Anda tidak dapat menghapus kepengurusan akun Anda sendiri.']);
        }

        $memberPeriod->delete();

        return back()->with('success', 'Anggota berhasil dikeluarkan dari periode ini.');
    }
}
