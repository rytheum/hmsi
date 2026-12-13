<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\Document;
use App\Models\Letter;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseFourArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_sekretaris_can_crud_letters_and_documents(): void
    {
        Storage::fake('public');

        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $sekretaris = Member::create(['nim' => '422024002', 'name' => 'Sekretaris', 'password' => '422024002']);
        MemberPeriod::create([
            'member_id' => $sekretaris->id,
            'period_id' => $period->id,
            'role' => MemberRole::Sekretaris,
            'status' => 'aktif',
        ]);

        // Letter CRUD
        $this->actingAs($sekretaris)->post('/letters', [
            'type' => 'peminjaman_ruangan',
            'destination' => 'UAA',
            'subject' => 'Peminjaman Ruang Auditorium',
            'status' => 'diajukan',
        ])->assertRedirect();

        $letter = Letter::query()->firstOrFail();
        $this->assertStringContainsString('/HMSI/', $letter->number);

        $this->actingAs($sekretaris)->put("/letters/{$letter->id}", [
            'number' => $letter->number,
            'type' => 'peminjaman_ruangan',
            'destination' => 'UAA',
            'subject' => 'Peminjaman Ruang Auditorium (Revisi)',
            'status' => 'terbit',
        ])->assertRedirect();

        $this->assertDatabaseHas('letters', ['id' => $letter->id, 'status' => 'terbit']);

        // Document CRUD
        $this->actingAs($sekretaris)->post('/documents', [
            'title' => 'Dokumen Sertijab 2026',
            'category' => 'sertijab',
            'document_file' => UploadedFile::fake()->create('sertijab.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $doc = Document::query()->firstOrFail();
        $this->assertDatabaseHas('documents', ['id' => $doc->id, 'category' => 'sertijab']);

        $this->actingAs($sekretaris)->delete("/letters/{$letter->id}")->assertRedirect();
        $this->actingAs($sekretaris)->delete("/documents/{$doc->id}")->assertRedirect();
        $this->assertDatabaseMissing('letters', ['id' => $letter->id]);
        $this->assertDatabaseMissing('documents', ['id' => $doc->id]);
    }
}
