<?php

namespace App\Http\Controllers;

use App\Enums\MemberRole;
use App\Models\Division;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\RecruitmentApplication;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecruitmentController extends Controller
{
    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $divisions = Division::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->orderBy('name')
            ->get();
        $search = trim((string) $request->query('q', ''));

        $applications = RecruitmentApplication::query()
            ->with(['member', 'preferredDivision', 'placedDivision'])
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('member', function ($mq) use ($search) {
                    $mq->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('preferred_division_id'), fn ($q) => $q->where('preferred_division_id', $request->integer('preferred_division_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('recruitments.index', compact('applications', 'divisions', 'search'));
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
            'preferred_division_id' => ['required', 'exists:divisions,id'],
            'stage' => ['nullable', 'string', 'max:50'],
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
                    'password' => $data['nim'],
                ]);
            } else {
                $member->update([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? $member->phone,
                    'angkatan' => $data['angkatan'] ?? $member->angkatan,
                    'lkmm1_status' => $data['lkmm1_status'],
                ]);
            }

            RecruitmentApplication::query()->updateOrCreate(
                [
                    'member_id' => $member->id,
                    'period_id' => $period->id,
                ],
                [
                    'preferred_division_id' => $data['preferred_division_id'],
                    'stage' => ! empty($data['stage']) ? $data['stage'] : 'administrasi',
                    'status' => 'proses',
                ]
            );
        });

        return back()->with('success', 'Calon anggota berhasil didaftarkan untuk seleksi.');
    }

    public function update(Request $request, RecruitmentApplication $recruitment): RedirectResponse
    {
        $data = $request->validate([
            'preferred_division_id' => ['nullable', 'exists:divisions,id'],
            'placed_division_id' => ['nullable', 'exists:divisions,id'],
            'stage' => ['required', 'string', 'max:50'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'interview_done' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['proses', 'diterima', 'ditolak'])],
        ]);

        $changed = false;
        DB::transaction(function () use ($data, $recruitment, &$changed) {
            $placedDivisionId = $data['placed_division_id'] ?? $recruitment->placed_division_id ?? $data['preferred_division_id'] ?? $recruitment->preferred_division_id;

            $recruitment->fill([
                'preferred_division_id' => $data['preferred_division_id'] ?? $recruitment->preferred_division_id,
                'placed_division_id' => $data['status'] === 'diterima' ? $placedDivisionId : ($data['placed_division_id'] ?? null),
                'stage' => $data['stage'],
                'score' => $data['score'] ?? null,
                'interview_done' => (bool) ($data['interview_done'] ?? false),
                'status' => $data['status'],
            ]);

            if (! $recruitment->isDirty()) {
                return;
            }

            $changed = true;
            $recruitment->save();

            if ($data['status'] === 'diterima') {
                MemberPeriod::query()->updateOrCreate(
                    [
                        'member_id' => $recruitment->member_id,
                        'period_id' => $recruitment->period_id,
                    ],
                    [
                        'division_id' => $placedDivisionId,
                        'position' => 'Staf Muda',
                        'role' => MemberRole::Anggota,
                        'status' => 'aktif',
                    ]
                );
            }
        });

        if (! $changed) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $msg = $data['status'] === 'diterima'
            ? 'Calon anggota diterima dan otomatis ditempatkan sebagai pengurus divisi terpilih.'
            : 'Data seleksi calon anggota berhasil diperbarui.';

        return back()->with('success', $msg);
    }

    public function destroy(RecruitmentApplication $recruitment): RedirectResponse
    {
        $recruitment->delete();

        return back()->with('success', 'Data pendaftaran calon anggota berhasil dihapus.');
    }
}
