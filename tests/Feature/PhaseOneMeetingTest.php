<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Meeting;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseOneMeetingTest extends TestCase
{
    use RefreshDatabase;

    public function test_sekretaris_can_crud_meeting_and_record_bulk_attendances(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $sekretaris = Member::create([
            'nim' => '422024001',
            'name' => 'Sekretaris',
            'password' => '422024001',
        ]);

        $anggota = Member::create([
            'nim' => '422025010',
            'name' => 'Anggota Satu',
            'password' => '422025010',
        ]);

        MemberPeriod::create([
            'member_id' => $sekretaris->id,
            'period_id' => $period->id,
            'role' => MemberRole::Sekretaris,
            'status' => 'aktif',
        ]);

        MemberPeriod::create([
            'member_id' => $anggota->id,
            'period_id' => $period->id,
            'role' => MemberRole::Anggota,
            'status' => 'aktif',
        ]);

        // Create meeting
        $this->actingAs($sekretaris)->post('/meetings', [
            'title' => 'Rapat Pleno I',
            'type' => 'rapat_umum',
            'held_at' => '2026-10-15',
            'minutes' => 'Pembahasan proker awal.',
        ])->assertRedirect();

        $meeting = Meeting::query()->firstOrFail();

        // Update meeting minutes
        $this->actingAs($sekretaris)->put("/meetings/{$meeting->id}", [
            'title' => 'Rapat Pleno I (Revisi)',
            'type' => 'rapat_bph',
            'held_at' => '2026-10-16',
            'minutes' => 'Notulensi final.',
        ])->assertRedirect();

        $this->assertDatabaseHas('meetings', [
            'id' => $meeting->id,
            'title' => 'Rapat Pleno I (Revisi)',
            'type' => 'rapat_bph',
        ]);

        // Save bulk attendances
        $this->actingAs($sekretaris)->post("/meetings/{$meeting->id}/attendances", [
            'attendances' => [
                $sekretaris->id => ['status' => 'hadir', 'reason' => ''],
                $anggota->id => ['status' => 'izin', 'reason' => 'Kuliah pengganti'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'meeting_id' => $meeting->id,
            'member_id' => $sekretaris->id,
            'status' => 'hadir',
        ]);

        $this->assertDatabaseHas('attendances', [
            'meeting_id' => $meeting->id,
            'member_id' => $anggota->id,
            'status' => 'izin',
            'reason' => 'Kuliah pengganti',
        ]);

        // Delete meeting
        $this->actingAs($sekretaris)->delete("/meetings/{$meeting->id}")->assertRedirect('/meetings');
        $this->assertDatabaseMissing('meetings', ['id' => $meeting->id]);
    }

    public function test_anggota_cannot_mutate_meetings_or_attendances(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $anggota = Member::create([
            'nim' => '422025099',
            'name' => 'Anggota',
            'password' => '422025099',
        ]);

        MemberPeriod::create([
            'member_id' => $anggota->id,
            'period_id' => $period->id,
            'role' => MemberRole::Anggota,
            'status' => 'aktif',
        ]);

        $meeting = Meeting::create([
            'period_id' => $period->id,
            'title' => 'Rapat Divisi',
            'type' => 'rapat_divisi',
            'held_at' => '2026-10-20',
        ]);

        $this->actingAs($anggota)->get('/meetings')->assertOk();
        $this->actingAs($anggota)->get("/meetings/{$meeting->id}")->assertOk();
        $this->actingAs($anggota)->post('/meetings', [
            'type' => 'rapat_umum',
            'held_at' => '2026-10-21',
        ])->assertForbidden();
    }
}
