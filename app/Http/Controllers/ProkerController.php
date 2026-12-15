<?php

namespace App\Http\Controllers;

use App\Models\ApprovalStep;
use App\Models\BudgetItem;
use App\Models\BudgetRequest;
use App\Models\Division;
use App\Models\FundSource;
use App\Models\MemberPeriod;
use App\Models\Partner;
use App\Models\Proker;
use App\Models\Proposal;
use App\Models\Report;
use App\Models\Setting;
use App\Models\Squad;
use App\Models\SquadMember;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProkerController extends Controller
{
    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();

        $divisions = Division::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->orderBy('name')
            ->get();

        $fundSources = FundSource::query()->orderBy('id')->get();

        $prokers = Proker::query()
            ->with(['leadDivision', 'fundSource', 'squad.chair'])
            ->withCount(['proposals', 'reports'])
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->when($request->filled('division_id'), fn ($q) => $q->where('lead_division_id', $request->integer('division_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('planned_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('prokers.index', compact('prokers', 'divisions', 'fundSources'));
    }

    public function store(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'lead_division_id' => ['nullable', 'exists:divisions,id'],
            'planned_date' => ['nullable', 'date'],
            'est_budget' => ['nullable', 'numeric', 'min:0'],
            'fund_source_id' => ['nullable', 'exists:fund_sources,id'],
            'target_participants' => ['nullable', 'string', 'max:191'],
            'goal' => ['nullable', 'string'],
            'success_indicator' => ['nullable', 'string'],
            'in_rpk' => ['nullable', 'boolean'],
        ]);

        $proker = Proker::create([
            'period_id' => $period->id,
            'lead_division_id' => $data['lead_division_id'] ?? null,
            'name' => $data['name'],
            'goal' => $data['goal'] ?? null,
            'target_participants' => $data['target_participants'] ?? null,
            'planned_date' => $data['planned_date'] ?? null,
            'est_budget' => $data['est_budget'] ?? 0,
            'fund_source_id' => $data['fund_source_id'] ?? null,
            'success_indicator' => $data['success_indicator'] ?? null,
            'in_rpk' => (bool) ($data['in_rpk'] ?? false),
            'status' => 'rencana',
        ]);

        return redirect()
            ->route('prokers.show', $proker)
            ->with('success', 'Program Kerja berhasil dibuat.');
    }

    public function show(Proker $proker): View
    {
        $proker->load([
            'leadDivision',
            'fundSource',
            'squad.chair',
            'squad.members.member',
            'proposals.approvalSteps',
            'budgetRequests.fundSource',
            'budgetRequests.items',
            'reports',
            'partners',
        ]);

        $divisions = Division::query()
            ->where('period_id', $proker->period_id)
            ->orderBy('name')
            ->get();

        $fundSources = FundSource::query()->orderBy('id')->get();

        $activeMembers = MemberPeriod::query()
            ->with('member')
            ->where('period_id', $proker->period_id)
            ->where('status', 'aktif')
            ->get();

        return view('prokers.show', compact(
            'proker',
            'divisions',
            'fundSources',
            'activeMembers'
        ));
    }

    public function update(Request $request, Proker $proker): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'lead_division_id' => ['nullable', 'exists:divisions,id'],
            'planned_date' => ['nullable', 'date'],
            'est_budget' => ['nullable', 'numeric', 'min:0'],
            'fund_source_id' => ['nullable', 'exists:fund_sources,id'],
            'target_participants' => ['nullable', 'string', 'max:191'],
            'goal' => ['nullable', 'string'],
            'success_indicator' => ['nullable', 'string'],
            'in_rpk' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['rencana', 'berjalan', 'selesai', 'batal'])],
        ]);

        $proker->fill([
            'name' => $data['name'],
            'lead_division_id' => $data['lead_division_id'] ?? null,
            'planned_date' => $data['planned_date'] ?? null,
            'est_budget' => $data['est_budget'] ?? 0,
            'fund_source_id' => $data['fund_source_id'] ?? null,
            'target_participants' => $data['target_participants'] ?? null,
            'goal' => $data['goal'] ?? null,
            'success_indicator' => $data['success_indicator'] ?? null,
            'in_rpk' => (bool) ($data['in_rpk'] ?? false),
            'status' => $data['status'],
        ]);

        if (! $proker->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $proker->save();

        return back()->with('success', 'Data Program Kerja berhasil diperbarui.');
    }

    public function destroy(Proker $proker): RedirectResponse
    {
        $proker->delete();

        return redirect()->route('prokers.index')->with('success', 'Program Kerja berhasil dihapus.');
    }

    public function saveSquad(Request $request, Proker $proker): RedirectResponse
    {
        $data = $request->validate([
            'chair_member_id' => ['required', 'exists:members,id'],
        ]);

        Squad::query()->updateOrCreate(
            ['proker_id' => $proker->id],
            [
                'chair_member_id' => $data['chair_member_id'],
                'status' => 'aktif',
                'dissolved_at' => null,
            ]
        );

        return back()->with('success', 'Ketua Pelaksana & Squad berhasil disimpan.');
    }

    public function addSquadMember(Request $request, Proker $proker): RedirectResponse
    {
        $squad = $proker->squad;
        if (! $squad) {
            return back()->withErrors(['squad' => 'Tentukan Ketua Pelaksana Squad terlebih dahulu.']);
        }

        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'field' => ['required', 'string', 'max:100'],
            'role_desc' => ['nullable', 'string', 'max:191'],
        ]);

        SquadMember::query()->updateOrCreate(
            ['squad_id' => $squad->id, 'member_id' => $data['member_id']],
            ['field' => $data['field'], 'role_desc' => $data['role_desc'] ?? null]
        );

        return back()->with('success', 'Anggota panitia berhasil ditambahkan ke Squad.');
    }

    public function removeSquadMember(SquadMember $squadMember): RedirectResponse
    {
        $squadMember->delete();

        return back()->with('success', 'Anggota panitia dikeluarkan dari Squad.');
    }

    public function attachPartner(Request $request, Proker $proker): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'type' => ['required', 'string', 'max:50'],
            'contact' => ['nullable', 'string', 'max:191'],
            'status' => ['required', Rule::in(['rencana', 'negosiasi', 'sepakat', 'batal'])],
        ]);

        $partner = Partner::query()->firstOrCreate(
            ['name' => $data['name']],
            ['type' => $data['type'], 'contact' => $data['contact'] ?? null]
        );

        $proker->partners()->syncWithoutDetaching([
            $partner->id => ['status' => $data['status']],
        ]);

        return back()->with('success', 'Mitra proker berhasil ditambahkan.');
    }

    public function storeProposal(Request $request, Proker $proker): RedirectResponse
    {
        $request->validate([
            'proposal_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        $fileUrl = null;
        if ($request->hasFile('proposal_file')) {
            $path = $request->file('proposal_file')->store('proposals', 'public');
            $fileUrl = Storage::url($path);
        }

        DB::transaction(function () use ($proker, $fileUrl) {
            $nextVersion = ($proker->proposals()->max('version') ?? 0) + 1;

            $proposal = Proposal::create([
                'proker_id' => $proker->id,
                'version' => $nextVersion,
                'file_url' => $fileUrl,
                'internal_check_status' => 'menunggu',
                'status' => 'diajukan',
            ]);

            $orderRaw = Setting::getForPeriod(
                $proker->period_id,
                'approval_order',
                'Ketua HMSI, Ketua Pelaksana, BEM FTC, BPM FTC, Kaprodi, Dekan FTC, WR III'
            );

            $roles = collect(explode(',', (string) $orderRaw))
                ->map(fn (string $r) => trim($r))
                ->filter()
                ->values();

            foreach ($roles as $idx => $roleName) {
                ApprovalStep::create([
                    'proposal_id' => $proposal->id,
                    'step_order' => $idx + 1,
                    'approver_role' => $roleName,
                    'status' => 'menunggu',
                ]);
            }
        });

        return back()->with('success', 'Proposal dan tahapan persetujuan (Pasal 10) berhasil dibuat.');
    }

    public function signApprovalStep(Request $request, ApprovalStep $step): RedirectResponse
    {
        if (! $step->isUnlocked()) {
            return back()->withErrors(['approval' => 'Tahap persetujuan sebelumnya belum selesai.']);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['selesai', 'revisi', 'ditolak'])],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($step, $data) {
            $step->update([
                'status' => $data['status'],
                'signed_at' => $data['status'] === 'selesai' ? now()->toDateString() : null,
                'notes' => $data['notes'] ?? null,
            ]);

            $proposal = $step->proposal;
            $hasRemaining = $proposal->approvalSteps()->where('status', '!=', 'selesai')->exists();
            if (! $hasRemaining) {
                $proposal->update(['status' => 'disetujui']);
            } elseif ($data['status'] === 'revisi') {
                $proposal->update(['status' => 'revisi']);
            } elseif ($data['status'] === 'ditolak') {
                $proposal->update(['status' => 'ditolak']);
            }
        });

        return back()->with('success', "Status persetujuan {$step->approver_role} diperbarui.");
    }

    public function storeBudgetRequest(Request $request, Proker $proker): RedirectResponse
    {
        $data = $request->validate([
            'fund_source_id' => ['required', 'exists:fund_sources,id'],
            'status' => ['required', Rule::in(['draft', 'diajukan', 'disetujui', 'ditolak'])],
        ]);

        BudgetRequest::create([
            'proker_id' => $proker->id,
            'fund_source_id' => $data['fund_source_id'],
            'status' => $data['status'],
            'submitted_at' => $data['status'] === 'diajukan' ? now()->toDateString() : null,
            'approved_at' => $data['status'] === 'disetujui' ? now()->toDateString() : null,
        ]);

        return back()->with('success', 'Pengajuan RAB berhasil dibuat.');
    }

    public function destroyBudgetRequest(BudgetRequest $budgetRequest): RedirectResponse
    {
        $budgetRequest->delete();

        return back();
    }

    public function addBudgetItem(Request $request, BudgetRequest $budgetRequest): RedirectResponse
    {
        $data = $request->validate([
            'item_name' => ['required', 'string', 'max:191'],
            'qty' => ['required', 'integer', 'min:1'],
            'unit' => ['required', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        BudgetItem::create([
            'request_id' => $budgetRequest->id,
            'item_name' => $data['item_name'],
            'qty' => $data['qty'],
            'unit' => $data['unit'],
            'unit_price' => $data['unit_price'],
            'total' => $data['qty'] * $data['unit_price'],
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Item rincian RAB ditambahkan.');
    }

    public function destroyBudgetItem(BudgetItem $budgetItem): RedirectResponse
    {
        $budgetItem->delete();

        return back()->with('success', 'Item rincian RAB dihapus.');
    }

    public function storeReport(Request $request, Proker $proker): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['LPU', 'LPJ'])],
            'due_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['belum_kumpul', 'dikumpulkan', 'revisi', 'diarsipkan'])],
            'report_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        $fileUrl = null;
        if ($request->hasFile('report_file')) {
            $path = $request->file('report_file')->store('reports', 'public');
            $fileUrl = Storage::url($path);
        }

        $dueDate = $data['due_date'] ?? null;
        if (! $dueDate && $proker->planned_date) {
            $days = (int) Setting::getForPeriod($proker->period_id, 'lpj_deadline_days', '14');
            $dueDate = $proker->planned_date->copy()->addDays($days)->toDateString();
        }

        DB::transaction(function () use ($proker, $data, $dueDate, $fileUrl) {
            Report::create([
                'proker_id' => $proker->id,
                'type' => $data['type'],
                'due_date' => $dueDate,
                'submitted_at' => in_array($data['status'], ['dikumpulkan', 'diarsipkan'], true) ? now()->toDateString() : null,
                'file_url' => $fileUrl,
                'status' => $data['status'],
            ]);

            if ($data['type'] === 'LPJ' && $data['status'] === 'diarsipkan' && $proker->squad) {
                $proker->squad->update([
                    'status' => 'bubar',
                    'dissolved_at' => now()->toDateString(),
                ]);
            }
        });

        return back()->with('success', "Laporan {$data['type']} berhasil disimpan.");
    }

    public function updateReportStatus(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['belum_kumpul', 'dikumpulkan', 'revisi', 'diarsipkan'])],
        ]);

        DB::transaction(function () use ($report, $data) {
            $report->update([
                'status' => $data['status'],
                'submitted_at' => $report->submitted_at ?? (in_array($data['status'], ['dikumpulkan', 'diarsipkan'], true) ? now()->toDateString() : null),
            ]);

            if ($report->type === 'LPJ' && $data['status'] === 'diarsipkan' && $report->proker?->squad) {
                $report->proker->squad->update([
                    'status' => 'bubar',
                    'dissolved_at' => now()->toDateString(),
                ]);
            }
        });

        return back();
    }

    public function destroyReport(Report $report): RedirectResponse
    {
        $report->delete();

        return back();
    }
}
