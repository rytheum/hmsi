<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Division;
use App\Models\EvalFinding;
use App\Models\EvalIndicator;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFiveEvaluationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pasal_5_6_relasi_evaluasi_only_evaluated_by_ketua_or_wakil(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $divRelasi = Division::create(['period_id' => $period->id, 'name' => 'Relasi & Evaluasi']);
        $indicator = EvalIndicator::create(['period_id' => $period->id, 'name' => 'Kedisiplinan', 'weight' => 1]);

        $ketua = Member::create(['nim' => '422024005', 'name' => 'JOSEVAN', 'password' => '422024005']);
        $koor = Member::create(['nim' => '422024010', 'name' => 'Koordinator', 'password' => '422024010']);
        $target = Member::create(['nim' => '422025015', 'name' => 'Staf Relasi', 'password' => '422025015']);

        MemberPeriod::create(['member_id' => $ketua->id, 'period_id' => $period->id, 'role' => MemberRole::Ketua, 'status' => 'aktif']);
        MemberPeriod::create(['member_id' => $koor->id, 'period_id' => $period->id, 'role' => MemberRole::Koordinator, 'status' => 'aktif']);
        MemberPeriod::create(['member_id' => $target->id, 'period_id' => $period->id, 'division_id' => $divRelasi->id, 'role' => MemberRole::Anggota, 'status' => 'aktif']);

        // Koordinator forbidden from scoring Relasi & Evaluasi member
        $this->actingAs($koor)->post('/evaluations/scores', [
            'member_id' => $target->id,
            'indicator_id' => $indicator->id,
            'month' => '2026-10',
            'score' => 85,
        ])->assertForbidden();

        // Ketua allowed
        $this->actingAs($ketua)->post('/evaluations/scores', [
            'member_id' => $target->id,
            'indicator_id' => $indicator->id,
            'month' => '2026-10',
            'score' => 90,
        ])->assertRedirect();

        $this->assertDatabaseHas('eval_scores', ['member_id' => $target->id, 'score' => 90.00]);
    }

    public function test_eval_finding_escalation_and_anonymous_feedback_and_achievement(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $ketua = Member::create(['nim' => '422024005', 'name' => 'JOSEVAN', 'password' => '422024005']);
        $anggota = Member::create(['nim' => '422025020', 'name' => 'Anggota', 'password' => '422025020']);

        MemberPeriod::create(['member_id' => $ketua->id, 'period_id' => $period->id, 'role' => MemberRole::Ketua, 'status' => 'aktif']);
        MemberPeriod::create(['member_id' => $anggota->id, 'period_id' => $period->id, 'role' => MemberRole::Anggota, 'status' => 'aktif']);

        // Finding escalation
        $this->actingAs($ketua)->post('/evaluations/findings', [
            'member_id' => $anggota->id,
            'indicator_type' => 'Kehadiran Rapat',
            'step_status' => 'komunikasi_langsung',
        ])->assertRedirect();

        $finding = EvalFinding::query()->firstOrFail();
        $this->actingAs($ketua)->patch("/evaluations/findings/{$finding->id}", ['step_status' => 'lapor_ketua'])->assertRedirect();
        $this->assertTrue($finding->fresh()->escalated_to_chair);

        // Anonymous feedback
        $this->actingAs($anggota)->post('/feedbacks', [
            'type' => 'aspirasi',
            'content' => 'Jadwal rapat sebaiknya malam.',
            'is_anonymous' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('feedbacks', ['is_anonymous' => true, 'status' => 'baru']);

        // Achievement
        $this->actingAs($ketua)->post('/achievements', [
            'member_id' => $anggota->id,
            'title' => 'Juara 1 UI/UX',
            'category' => 'kompetisi',
            'achieved_at' => '2026-10-10',
        ])->assertRedirect();

        $this->assertDatabaseHas('achievements', ['member_id' => $anggota->id, 'title' => 'Juara 1 UI/UX']);
    }
}
