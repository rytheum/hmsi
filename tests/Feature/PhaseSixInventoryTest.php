<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseSixInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_item_and_loan_return_flow(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $koor = Member::create(['nim' => '422024017', 'name' => 'Alvin', 'password' => '422024017']);
        MemberPeriod::create([
            'member_id' => $koor->id,
            'period_id' => $period->id,
            'role' => MemberRole::Koordinator,
            'status' => 'aktif',
        ]);

        $this->actingAs($koor)->post('/inventory/items', [
            'name' => 'Proyektor Epson',
            'qty' => 2,
            'condition' => 'baik',
        ])->assertRedirect();

        $item = InventoryItem::query()->firstOrFail();

        $this->actingAs($koor)->post('/inventory/loans', [
            'item_id' => $item->id,
            'member_id' => $koor->id,
            'loaned_at' => '2026-10-15',
        ])->assertRedirect();

        $loan = InventoryLoan::query()->firstOrFail();
        $this->assertSame('dipinjam', $loan->status);

        $this->actingAs($koor)->patch("/inventory/loans/{$loan->id}/return")->assertRedirect();
        $this->assertSame('dikembalikan', $loan->fresh()->status);
        $this->assertNotNull($loan->fresh()->returned_at);
    }
}
