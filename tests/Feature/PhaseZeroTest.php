<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseZeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_login_with_nim_and_audit_log_is_recorded(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $member = Member::create([
            'nim' => '2401099',
            'name' => 'Tester HMSI',
            'email' => 'tester@hmsi.test',
            'password' => 'secret123',
        ]);

        MemberPeriod::create([
            'member_id' => $member->id,
            'period_id' => $period->id,
            'role' => MemberRole::Ketua,
            'status' => 'aktif',
        ]);

        $response = $this->post('/login', [
            'login' => '2401099',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($member);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $member->id,
            'entity' => 'members',
            'action' => 'login',
        ]);
    }

    public function test_anggota_cannot_access_ketua_or_sekretaris_routes(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $member = Member::create([
            'nim' => '2501099',
            'name' => 'Anggota Biasa',
            'email' => 'anggota99@hmsi.test',
            'password' => 'secret123',
        ]);

        MemberPeriod::create([
            'member_id' => $member->id,
            'period_id' => $period->id,
            'role' => MemberRole::Anggota,
            'status' => 'aktif',
        ]);

        $this->actingAs($member)
            ->post('/divisions', ['name' => 'Divisi Baru'])
            ->assertForbidden();

        $this->actingAs($member)
            ->get('/audit-logs')
            ->assertForbidden();
    }

    public function test_archive_period_is_read_only_for_mutations(): void
    {
        $archive = Period::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-08-31',
            'is_active' => false,
        ]);

        $member = Member::create([
            'nim' => '2401001',
            'name' => 'Ketua Arsip',
            'email' => 'ketua.arsip@hmsi.test',
            'password' => 'secret123',
        ]);

        MemberPeriod::create([
            'member_id' => $member->id,
            'period_id' => $archive->id,
            'role' => MemberRole::Ketua,
            'status' => 'aktif',
        ]);

        $this->actingAs($member)
            ->withSession(['selected_period_id' => $archive->id])
            ->post('/divisions', ['name' => 'Divisi Terlarang'])
            ->assertForbidden();
    }

    public function test_ketua_can_create_division_and_audit_log_records_diff(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $member = Member::create([
            'nim' => '2401001',
            'name' => 'Ketua Aktif',
            'email' => 'ketua@hmsi.test',
            'password' => 'secret123',
        ]);

        MemberPeriod::create([
            'member_id' => $member->id,
            'period_id' => $period->id,
            'role' => MemberRole::Ketua,
            'status' => 'aktif',
        ]);

        $this->actingAs($member)
            ->post('/divisions', ['name' => 'Ristek'])
            ->assertRedirect();

        $this->assertDatabaseHas('divisions', ['name' => 'Ristek']);
        $this->assertTrue(
            AuditLog::query()->where('entity', 'divisions')->where('action', 'created')->exists()
        );
    }

    public function test_ketua_can_switch_active_period_back_and_forth_without_lockout(): void
    {
        $p1 = Period::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-08-31',
            'is_active' => false,
        ]);

        $p2 = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $ketua = Member::create([
            'nim' => '2401001',
            'name' => 'Ketua HMSI',
            'email' => 'ketua@hmsi.test',
            'password' => 'secret123',
        ]);

        MemberPeriod::create([
            'member_id' => $ketua->id,
            'period_id' => $p2->id,
            'role' => MemberRole::Ketua,
            'status' => 'aktif',
        ]);

        $this->actingAs($ketua)
            ->post("/periods/{$p1->id}/activate")
            ->assertRedirect();

        $this->assertTrue($p1->fresh()->is_active);
        $this->assertFalse($p2->fresh()->is_active);

        $this->actingAs($ketua)
            ->post("/periods/{$p2->id}/activate")
            ->assertRedirect();

        $this->assertTrue($p2->fresh()->is_active);
        $this->assertFalse($p1->fresh()->is_active);
    }

    public function test_ketua_can_update_period_dates(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $ketua = Member::create([
            'nim' => '2401001',
            'name' => 'Ketua HMSI',
            'email' => 'ketua@hmsi.test',
            'password' => 'secret123',
        ]);

        MemberPeriod::create([
            'member_id' => $ketua->id,
            'period_id' => $period->id,
            'role' => MemberRole::Ketua,
            'status' => 'aktif',
        ]);

        $this->actingAs($ketua)
            ->put("/periods/{$period->id}", [
                'name' => '2026/2027 Revisi',
                'start_date' => '2026-10-01',
                'end_date' => '2027-09-30',
            ])
            ->assertRedirect();

        $period->refresh();
        $this->assertSame('2026/2027 Revisi', $period->name);
        $this->assertSame('2026-10-01', $period->start_date->format('Y-m-d'));
        $this->assertSame('2027-09-30', $period->end_date->format('Y-m-d'));
    }

    public function test_full_crud_for_divisions_members_periods_and_custom_settings(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $archive = Period::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-08-31',
            'is_active' => false,
        ]);

        $ketua = Member::create([
            'nim' => '2401001',
            'name' => 'Ketua HMSI',
            'email' => 'ketua@hmsi.test',
            'password' => 'secret123',
        ]);

        MemberPeriod::create([
            'member_id' => $ketua->id,
            'period_id' => $period->id,
            'role' => MemberRole::Ketua,
            'status' => 'aktif',
        ]);

        // Division Update & Delete
        $div = Division::create(['period_id' => $period->id, 'name' => 'Humas']);
        $this->actingAs($ketua)->put("/divisions/{$div->id}", ['name' => 'Relasi'])->assertRedirect();
        $this->assertDatabaseHas('divisions', ['id' => $div->id, 'name' => 'Relasi']);
        $this->actingAs($ketua)->delete("/divisions/{$div->id}")->assertRedirect();
        $this->assertDatabaseMissing('divisions', ['id' => $div->id]);

        // Member Create (NIM & Nama only, no email), Update, Search, Delete
        $this->actingAs($ketua)->post('/members', [
            'nim' => '2501010',
            'name' => 'Budi Santoso',
            'angkatan' => 2025,
            'lkmm1_status' => 'belum',
            'position' => 'Staf Muda',
            'role' => MemberRole::Anggota->value,
        ])->assertRedirect();

        $mp = MemberPeriod::query()->whereHas('member', fn ($q) => $q->where('nim', '2501010'))->firstOrFail();
        $this->actingAs($ketua)->put("/members/{$mp->id}", [
            'name' => 'Budi Santoso Updated',
            'phone' => '08123456789',
            'angkatan' => 2025,
            'lkmm1_status' => 'lulus',
            'position' => 'Staf Ahli',
            'role' => MemberRole::Koordinator->value,
            'status' => 'aktif',
        ])->assertRedirect();
        $this->assertDatabaseHas('members', ['id' => $mp->member_id, 'name' => 'Budi Santoso Updated', 'lkmm1_status' => 'lulus']);
        $this->assertDatabaseHas('member_periods', ['id' => $mp->id, 'role' => 'koordinator', 'position' => 'Staf Ahli']);

        $this->actingAs($ketua)->get('/members?q=2501010')->assertOk()->assertSee('Budi Santoso Updated');
        $this->actingAs($ketua)->delete("/members/{$mp->id}")->assertRedirect();
        $this->assertDatabaseMissing('member_periods', ['id' => $mp->id]);

        // Period Delete (non-active allowed, active blocked)
        $this->actingAs($ketua)->delete("/periods/{$period->id}")->assertSessionHasErrors('period');
        $this->actingAs($ketua)->delete("/periods/{$archive->id}")->assertRedirect();
        $this->assertDatabaseMissing('periods', ['id' => $archive->id]);

        // Custom Settings Create & Delete
        $this->actingAs($ketua)->post('/settings/custom', ['key' => 'denda_kas', 'value' => '5000'])->assertRedirect();
        $this->assertDatabaseHas('settings', ['period_id' => $period->id, 'key' => 'denda_kas', 'value' => '5000']);
        $settingId = \App\Models\Setting::where('key', 'denda_kas')->firstOrFail()->id;
        $this->actingAs($ketua)->delete("/settings/{$settingId}")->assertRedirect();
        $this->assertDatabaseMissing('settings', ['id' => $settingId]);
    }

    public function test_recruitment_selection_auto_places_member_into_selected_division(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $divPref = Division::create(['period_id' => $period->id, 'name' => 'PSDM']);
        $divPlaced = Division::create(['period_id' => $period->id, 'name' => 'Ristek']);

        $ketua = Member::create([
            'nim' => '2401001',
            'name' => 'Ketua HMSI',
            'password' => 'secret123',
        ]);

        MemberPeriod::create([
            'member_id' => $ketua->id,
            'period_id' => $period->id,
            'role' => MemberRole::Ketua,
            'status' => 'aktif',
        ]);

        $this->actingAs($ketua)->post('/recruitments', [
            'nim' => '2501088',
            'name' => 'Calon Anggota',
            'angkatan' => 2025,
            'lkmm1_status' => 'proses',
            'preferred_division_id' => $divPref->id,
        ])->assertRedirect();

        $app = \App\Models\RecruitmentApplication::query()->firstOrFail();

        $this->actingAs($ketua)->put("/recruitments/{$app->id}", [
            'preferred_division_id' => $divPref->id,
            'placed_division_id' => $divPlaced->id,
            'stage' => 'final',
            'score' => 88.5,
            'interview_done' => true,
            'status' => 'diterima',
        ])->assertRedirect();

        $this->assertDatabaseHas('recruitment_applications', [
            'id' => $app->id,
            'placed_division_id' => $divPlaced->id,
            'status' => 'diterima',
        ]);

        $this->assertDatabaseHas('member_periods', [
            'member_id' => $app->member_id,
            'period_id' => $period->id,
            'division_id' => $divPlaced->id,
            'role' => MemberRole::Anggota->value,
            'status' => 'aktif',
        ]);
    }

    public function test_period_transition_isolates_divisions_and_filters_angkatan_with_exception(): void
    {
        $p2026 = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $humas2026 = Division::create(['period_id' => $p2026->id, 'name' => 'Humas']);

        $josevan = Member::create(['nim' => '422024005', 'name' => 'JOSEVAN', 'angkatan' => 2024, 'password' => '422024005']);
        $nikeisha = Member::create(['nim' => '422024026', 'name' => 'Nikeisha', 'angkatan' => 2024, 'password' => '422024026']);
        $chendra = Member::create(['nim' => '422025003', 'name' => 'Chendra', 'angkatan' => 2025, 'password' => '422025003']);

        MemberPeriod::create(['member_id' => $josevan->id, 'period_id' => $p2026->id, 'role' => MemberRole::Ketua, 'status' => 'aktif']);
        MemberPeriod::create(['member_id' => $nikeisha->id, 'period_id' => $p2026->id, 'role' => MemberRole::Bendahara, 'status' => 'aktif']);
        MemberPeriod::create(['member_id' => $chendra->id, 'period_id' => $p2026->id, 'division_id' => $humas2026->id, 'role' => MemberRole::Wakil, 'status' => 'aktif']);

        $this->actingAs($josevan)->post('/periods', [
            'name' => '2027/2028',
            'start_date' => '2027-09-01',
            'end_date' => '2028-08-31',
            'copy_from_period_id' => $p2026->id,
            'copy_divisions' => 1,
            'copy_members' => 1,
            'min_angkatan' => 2025,
            'keep_nims' => '422024005',
            'copy_settings' => 1,
        ])->assertRedirect();

        $p2027 = Period::where('name', '2027/2028')->firstOrFail();

        // Divisions are isolated per period
        $humas2027 = Division::where('period_id', $p2027->id)->where('name', 'Humas')->firstOrFail();
        $this->actingAs($josevan)->put("/divisions/{$humas2027->id}", ['name' => 'Relasi Publik'])->assertRedirect();
        $this->assertDatabaseHas('divisions', ['id' => $humas2026->id, 'name' => 'Humas']);
        $this->assertDatabaseHas('divisions', ['id' => $humas2027->id, 'name' => 'Relasi Publik']);

        // Members carried over: Josevan (exception) + Chendra (2025), Nikeisha (2024) excluded from 2027/2028
        $this->assertDatabaseHas('member_periods', ['period_id' => $p2027->id, 'member_id' => $josevan->id]);
        $this->assertDatabaseHas('member_periods', ['period_id' => $p2027->id, 'member_id' => $chendra->id, 'division_id' => $humas2027->id]);
        $this->assertDatabaseMissing('member_periods', ['period_id' => $p2027->id, 'member_id' => $nikeisha->id]);
        $this->assertDatabaseHas('member_periods', ['period_id' => $p2026->id, 'member_id' => $nikeisha->id]);
    }

    public function test_member_can_change_password_with_valid_current_password(): void
    {
        $member = Member::create([
            'nim' => '422024005',
            'name' => 'JOSEVAN',
            'password' => '422024005',
        ]);

        $this->actingAs($member)->put('/password', [
            'current_password' => 'wrong-pass',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($member)->put('/password', [
            'current_password' => '422024005',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect();

        $this->post('/logout');
        $this->post('/login', [
            'login' => '422024005',
            'password' => 'newpass123',
        ])->assertRedirect('/dashboard');
    }

    public function test_security_headers_and_login_rate_limiting_are_active(): void
    {
        $response = $this->get('/login');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'login' => '422024005',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('login');
        }

        $this->post('/login', [
            'login' => '422024005',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
