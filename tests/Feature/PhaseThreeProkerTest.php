<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\ApprovalStep;
use App\Models\BudgetRequest;
use App\Models\Division;
use App\Models\FundSource;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\Period;
use App\Models\Proker;
use App\Models\Proposal;
use App\Models\Report;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThreeProkerTest extends TestCase
{
    use RefreshDatabase;

    public function test_proker_squad_sequential_proposal_rab_and_lpj_auto_dissolve(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        Setting::setForPeriod($period->id, 'approval_order', 'Ketua HMSI, Ketua Pelaksana, BEM FTC');
        Setting::setForPeriod($period->id, 'lpj_deadline_days', '14');

        $div = Division::create(['period_id' => $period->id, 'name' => 'Acara']);
        $source = FundSource::create(['name' => 'Kas HMSI', 'type' => 'KAS_HMSI']);

        $ketua = Member::create(['nim' => '422024005', 'name' => 'JOSEVAN', 'password' => '422024005']);
        $panitia = Member::create(['nim' => '422025023', 'name' => 'Christopher', 'password' => '422025023']);

        MemberPeriod::create(['member_id' => $ketua->id, 'period_id' => $period->id, 'role' => MemberRole::Ketua, 'status' => 'aktif']);
        MemberPeriod::create(['member_id' => $panitia->id, 'period_id' => $period->id, 'division_id' => $div->id, 'role' => MemberRole::Anggota, 'status' => 'aktif']);

        // 1. Create Proker
        $this->actingAs($ketua)->post('/prokers', [
            'name' => 'Seminar Nasional SI',
            'lead_division_id' => $div->id,
            'planned_date' => '2026-11-01',
            'est_budget' => 2500000,
            'fund_source_id' => $source->id,
            'in_rpk' => 1,
        ])->assertRedirect();

        $proker = Proker::query()->firstOrFail();

        // 2. Squad & SquadMember
        $this->actingAs($ketua)->post("/prokers/{$proker->id}/squad", ['chair_member_id' => $panitia->id])->assertRedirect();
        $this->actingAs($ketua)->post("/prokers/{$proker->id}/squad/members", [
            'member_id' => $panitia->id,
            'field' => 'Acara',
            'role_desc' => 'MC & Rundown',
        ])->assertRedirect();

        $this->assertDatabaseHas('squads', ['proker_id' => $proker->id, 'chair_member_id' => $panitia->id, 'status' => 'aktif']);
        $this->assertDatabaseHas('squad_members', ['member_id' => $panitia->id, 'field' => 'Acara']);

        // 3. Proposal & Sequential Approval Lock
        $this->actingAs($ketua)->post("/prokers/{$proker->id}/proposals")->assertRedirect();
        $proposal = Proposal::query()->firstOrFail();

        $step1 = ApprovalStep::where('proposal_id', $proposal->id)->where('step_order', 1)->firstOrFail();
        $step2 = ApprovalStep::where('proposal_id', $proposal->id)->where('step_order', 2)->firstOrFail();

        // Step 2 locked while Step 1 is pending
        $this->actingAs($ketua)->post("/approval-steps/{$step2->id}/sign", ['status' => 'selesai'])
            ->assertSessionHasErrors('approval');

        // Sign Step 1 -> Step 2 unlocks
        $this->actingAs($ketua)->post("/approval-steps/{$step1->id}/sign", ['status' => 'selesai'])->assertRedirect();
        $this->assertTrue($step2->fresh()->isUnlocked());

        // 4. Budget Request & Item
        $this->actingAs($ketua)->post("/prokers/{$proker->id}/budget-requests", [
            'fund_source_id' => $source->id,
            'status' => 'diajukan',
        ])->assertRedirect();

        $req = BudgetRequest::query()->firstOrFail();
        $this->actingAs($ketua)->post("/budget-requests/{$req->id}/items", [
            'item_name' => 'Konsumsi Peserta',
            'qty' => 50,
            'unit' => 'box',
            'unit_price' => 15000,
        ])->assertRedirect();

        $this->assertDatabaseHas('budget_items', ['request_id' => $req->id, 'total' => 750000.00]);

        // 5. Report LPJ Archived -> Auto-dissolve Squad (Pasal 7.8)
        $this->actingAs($ketua)->post("/prokers/{$proker->id}/reports", [
            'type' => 'LPJ',
            'status' => 'dikumpulkan',
        ])->assertRedirect();

        $report = Report::query()->where('proker_id', $proker->id)->where('type', 'LPJ')->firstOrFail();
        $this->assertSame('2026-11-15', $report->due_date->format('Y-m-d'));

        $this->actingAs($ketua)->patch("/reports/{$report->id}/status", ['status' => 'diarsipkan'])->assertRedirect();

        $this->assertSame('bubar', $proker->squad->fresh()->status);
        $this->assertNotNull($proker->squad->fresh()->dissolved_at);
    }
}
