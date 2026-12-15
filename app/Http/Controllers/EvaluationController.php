<?php

namespace App\Http\Controllers;

use App\Enums\MemberRole;
use App\Models\Attendance;
use App\Models\EvalFinding;
use App\Models\EvalIndicator;
use App\Models\EvalScore;
use App\Models\MemberPeriod;
use App\Models\Proker;
use App\Models\SquadMember;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $month = (string) $request->query('month', now()->format('Y-m'));

        $indicators = EvalIndicator::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->orderBy('id')
            ->get();

        $memberships = $period
            ? MemberPeriod::query()
                ->with(['member', 'division'])
                ->where('period_id', $period->id)
                ->where('status', 'aktif')
                ->orderBy('id')
                ->get()
            : collect();

        $squadCounts = SquadMember::query()
            ->whereHas('squad.proker', fn ($q) => $period ? $q->where('period_id', $period->id) : $q)
            ->selectRaw('member_id, count(*) as total')
            ->groupBy('member_id')
            ->pluck('total', 'member_id');

        $attendanceCounts = Attendance::query()
            ->where('status', 'hadir')
            ->whereHas('meeting', fn ($q) => $period ? $q->where('period_id', $period->id) : $q)
            ->selectRaw('member_id, count(*) as total')
            ->groupBy('member_id')
            ->pluck('total', 'member_id');

        $scores = EvalScore::query()
            ->with(['member', 'indicator', 'evaluator'])
            ->where('month', $month)
            ->when($period, fn ($q) => $q->whereHas('indicator', fn ($iq) => $iq->where('period_id', $period->id)))
            ->orderByDesc('id')
            ->get();

        $findings = EvalFinding::query()
            ->with(['member', 'proker'])
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $prokers = $period
            ? Proker::query()->where('period_id', $period->id)->orderBy('name')->get()
            : collect();

        return view('evaluations.index', compact(
            'month',
            'indicators',
            'memberships',
            'squadCounts',
            'attendanceCounts',
            'scores',
            'findings',
            'prokers'
        ));
    }

    public function storeIndicator(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:100'],
        ]);

        EvalIndicator::create([
            'period_id' => $period->id,
            'name' => $data['name'],
            'weight' => $data['weight'],
        ]);

        return back()->with('success', 'Indikator evaluasi berhasil ditambahkan.');
    }

    public function destroyIndicator(EvalIndicator $indicator): RedirectResponse
    {
        $indicator->delete();

        return back()->with('success', 'Indikator evaluasi dihapus.');
    }

    public function storeScore(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();

        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'indicator_id' => ['required', 'exists:eval_indicators,id'],
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        // Pasal 5.6: Evaluasi anggota Relasi & Evaluasi hanya dapat diisi oleh Ketua atau Wakil
        $targetMembership = MemberPeriod::query()
            ->with('division')
            ->where('member_id', $data['member_id'])
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->first();

        $divName = strtolower((string) $targetMembership?->division?->name);
        if (str_contains($divName, 'relasi') || str_contains($divName, 'evaluasi')) {
            if (! $request->user()->hasRoleInPeriod($period, [MemberRole::Ketua, MemberRole::Wakil])) {
                abort(403, 'Sesuai Pasal 5.6, evaluasi anggota Relasi & Evaluasi hanya dapat diisi oleh Ketua atau Wakil Ketua.');
            }
        }

        EvalScore::query()->updateOrCreate(
            [
                'member_id' => $data['member_id'],
                'indicator_id' => $data['indicator_id'],
                'month' => $data['month'],
            ],
            [
                'evaluator_id' => $request->user()->id,
                'score' => $data['score'],
            ]
        );

        return back()->with('success', 'Nilai evaluasi berhasil disimpan.');
    }

    public function storeFinding(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'proker_id' => ['nullable', 'exists:prokers,id'],
            'indicator_type' => ['required', 'string', 'max:100'],
            'step_status' => ['required', Rule::in(array_keys(EvalFinding::STEP_STATUSES))],
        ]);

        EvalFinding::create([
            'member_id' => $data['member_id'],
            'proker_id' => $data['proker_id'] ?? null,
            'indicator_type' => $data['indicator_type'],
            'step_status' => $data['step_status'],
            'escalated_to_chair' => $data['step_status'] === 'lapor_ketua',
        ]);

        return back()->with('success', 'Temuan evaluasi berhasil dicatat.');
    }

    public function updateFindingStatus(Request $request, EvalFinding $finding): RedirectResponse
    {
        $data = $request->validate([
            'step_status' => ['required', Rule::in(array_keys(EvalFinding::STEP_STATUSES))],
        ]);

        $finding->update([
            'step_status' => $data['step_status'],
            'escalated_to_chair' => $data['step_status'] === 'lapor_ketua',
        ]);

        return back()->with('success', 'Status tindak lanjut temuan diperbarui.');
    }

    public function destroyFinding(EvalFinding $finding): RedirectResponse
    {
        if ($finding->step_status !== 'lapor_ketua') {
            return back()->withErrors(['finding' => 'Hanya temuan yang sudah selesai (Lapor Ketua) yang dapat dihapus.']);
        }

        $finding->delete();

        return back()->with('success', 'Temuan evaluasi berhasil dihapus.');
    }
}
