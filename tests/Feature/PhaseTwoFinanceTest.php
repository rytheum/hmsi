<?php

namespace Tests\Feature;

use App\Enums\MemberRole;
use App\Models\FinanceTransaction;
use App\Models\FundSource;
use App\Models\KasBill;
use App\Models\KasPayment;
use App\Models\Member;
use App\Models\MemberPeriod;
use App\Models\Period;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseTwoFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_bendahara_can_generate_kas_bills_and_verify_payment_into_finance_transaction(): void
    {
        Storage::fake('public');

        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        Setting::setForPeriod($period->id, 'kas_monthly_amount', '20000');

        $bendahara = Member::create([
            'nim' => '422024026',
            'name' => 'Nikeisha',
            'password' => '422024026',
        ]);

        $anggota = Member::create([
            'nim' => '422025010',
            'name' => 'Anggota Kas',
            'password' => '422025010',
        ]);

        MemberPeriod::create([
            'member_id' => $bendahara->id,
            'period_id' => $period->id,
            'role' => MemberRole::Bendahara,
            'status' => 'aktif',
        ]);

        MemberPeriod::create([
            'member_id' => $anggota->id,
            'period_id' => $period->id,
            'role' => MemberRole::Anggota,
            'status' => 'aktif',
        ]);

        // Generate monthly bills
        $this->actingAs($bendahara)->post('/kas/generate', [
            'month' => '2026-10',
            'due_date' => '2026-10-31',
        ])->assertRedirect();

        $this->assertDatabaseHas('kas_bills', [
            'period_id' => $period->id,
            'member_id' => $anggota->id,
            'month' => '2026-10',
            'amount' => 20000.00,
            'status' => 'belum_bayar',
        ]);

        $bill = KasBill::query()->where('member_id', $anggota->id)->firstOrFail();

        // Anggota uploads payment proof
        $this->actingAs($anggota)->post("/kas/{$bill->id}/pay", [
            'paid_at' => '2026-10-15',
            'proof_file' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $this->assertSame('menunggu_verifikasi', $bill->fresh()->status);
        $payment = KasPayment::query()->where('bill_id', $bill->id)->firstOrFail();
        $this->assertNotNull($payment->proof_url);

        // Bendahara verifies payment -> lunas + auto FinanceTransaction
        $this->actingAs($bendahara)->post("/kas/payments/{$payment->id}/verify")->assertRedirect();

        $this->assertSame('lunas', $bill->fresh()->status);
        $this->assertSame($bendahara->id, $payment->fresh()->verified_by);
        $this->assertDatabaseHas('finance_transactions', [
            'period_id' => $period->id,
            'kas_payment_id' => $payment->id,
            'direction' => 'masuk',
            'amount' => 20000.00,
        ]);
    }

    public function test_finance_transaction_and_fund_source_crud_with_rbac(): void
    {
        $period = Period::create([
            'name' => '2026/2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-08-31',
            'is_active' => true,
        ]);

        $bendahara = Member::create(['nim' => '422024026', 'name' => 'Bendahara', 'password' => '422024026']);
        $anggota = Member::create(['nim' => '422025011', 'name' => 'Anggota', 'password' => '422025011']);

        MemberPeriod::create(['member_id' => $bendahara->id, 'period_id' => $period->id, 'role' => MemberRole::Bendahara, 'status' => 'aktif']);
        MemberPeriod::create(['member_id' => $anggota->id, 'period_id' => $period->id, 'role' => MemberRole::Anggota, 'status' => 'aktif']);

        // Anggota cannot create fund source or transaction
        $this->actingAs($anggota)->post('/finance/fund-sources', ['name' => 'Sponsor X', 'type' => 'SPONSOR'])->assertForbidden();

        // Bendahara CRUD FundSource
        $this->actingAs($bendahara)->post('/finance/fund-sources', ['name' => 'Sponsor A', 'type' => 'SPONSOR'])->assertRedirect();
        $source = FundSource::query()->where('name', 'Sponsor A')->firstOrFail();

        // Bendahara CRUD FinanceTransaction
        $this->actingAs($bendahara)->post('/finance/transactions', [
            'fund_source_id' => $source->id,
            'direction' => 'masuk',
            'amount' => 500000,
            'trx_date' => '2026-10-10',
            'description' => 'Dana Sponsor Awal',
        ])->assertRedirect();

        $trx = FinanceTransaction::query()->firstOrFail();

        $this->actingAs($bendahara)->put("/finance/transactions/{$trx->id}", [
            'fund_source_id' => $source->id,
            'direction' => 'keluar',
            'amount' => 150000,
            'trx_date' => '2026-10-12',
            'description' => 'Pembelian Perlengkapan',
        ])->assertRedirect();

        $this->assertDatabaseHas('finance_transactions', [
            'id' => $trx->id,
            'direction' => 'keluar',
            'amount' => 150000.00,
        ]);

        // Cannot delete fund source while transactions exist
        $this->actingAs($bendahara)->delete("/finance/fund-sources/{$source->id}")->assertSessionHasErrors('fund_source');

        $this->actingAs($bendahara)->delete("/finance/transactions/{$trx->id}")->assertRedirect();
        $this->assertDatabaseMissing('finance_transactions', ['id' => $trx->id]);

        $this->actingAs($bendahara)->delete("/finance/fund-sources/{$source->id}")->assertRedirect();
        $this->assertDatabaseMissing('fund_sources', ['id' => $source->id]);
    }
}
