<?php

namespace App\Http\Controllers;

use App\Models\FinanceTransaction;
use App\Models\FundSource;
use App\Models\KasBill;
use App\Models\KasPayment;
use App\Models\MemberPeriod;
use App\Models\Setting;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KasController extends Controller
{
    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $canManage = Gate::allows('manage-finance');

        $baseQuery = KasBill::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->when(! $canManage, fn ($q) => $q->where('member_id', $request->user()->id));

        $summary = [
            'total_bills' => (clone $baseQuery)->count(),
            'lunas_count' => (clone $baseQuery)->where('status', 'lunas')->count(),
            'pending_count' => (clone $baseQuery)->where('status', 'menunggu_verifikasi')->count(),
            'unpaid_count' => (clone $baseQuery)->where('status', 'belum_bayar')->count(),
            'total_collected' => (clone $baseQuery)->where('status', 'lunas')->sum('amount'),
        ];

        $bills = (clone $baseQuery)
            ->with(['member', 'payments.verifier'])
            ->when($request->filled('month'), fn ($q) => $q->where('month', $request->string('month')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('month')
            ->orderBy('status')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $defaultAmount = $period ? Setting::getForPeriod($period->id, 'kas_monthly_amount', '15000') : '15000';

        $activeMembers = $canManage && $period
            ? MemberPeriod::query()->with('member')->where('period_id', $period->id)->where('status', 'aktif')->get()
            : collect();

        return view('kas.index', compact(
            'bills',
            'summary',
            'defaultAmount',
            'activeMembers',
            'canManage'
        ));
    }

    public function generate(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'due_date' => ['required', 'date'],
            'amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $amount = $data['amount'] ?? Setting::getForPeriod($period->id, 'kas_monthly_amount', '15000');

        $memberIds = MemberPeriod::query()
            ->where('period_id', $period->id)
            ->where('status', 'aktif')
            ->pluck('member_id');

        $created = 0;
        DB::transaction(function () use ($memberIds, $period, $data, $amount, &$created) {
            foreach ($memberIds as $memberId) {
                $bill = KasBill::query()->firstOrCreate(
                    [
                        'period_id' => $period->id,
                        'member_id' => $memberId,
                        'month' => $data['month'],
                    ],
                    [
                        'amount' => $amount,
                        'due_date' => $data['due_date'],
                        'status' => 'belum_bayar',
                    ]
                );

                if ($bill->wasRecentlyCreated) {
                    $created++;
                }
            }
        });

        return back()->with('success', "Berhasil membuat {$created} tagihan kas baru untuk bulan {$data['month']}.");
    }

    public function storeBill(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
        ]);

        KasBill::query()->updateOrCreate(
            [
                'period_id' => $period->id,
                'member_id' => $data['member_id'],
                'month' => $data['month'],
            ],
            [
                'amount' => $data['amount'],
                'due_date' => $data['due_date'],
                'status' => 'belum_bayar',
            ]
        );

        return back()->with('success', 'Tagihan kas individu berhasil disimpan.');
    }

    public function updateBill(Request $request, KasBill $bill): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['belum_bayar', 'menunggu_verifikasi', 'lunas'])],
        ]);

        $bill->fill($data);
        if (! $bill->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $bill->save();

        return back()->with('success', 'Tagihan kas berhasil diperbarui.');
    }

    public function destroyBill(KasBill $bill): RedirectResponse
    {
        $bill->delete();

        return back()->with('success', 'Tagihan kas berhasil dihapus.');
    }

    public function pay(Request $request, KasBill $bill, PeriodContext $periodContext): RedirectResponse
    {
        if ($periodContext->isReadOnly()) {
            abort(403, 'Periode arsip bersifat read-only.');
        }

        if ($bill->member_id !== $request->user()->id && Gate::denies('manage-finance')) {
            abort(403, 'Anda hanya dapat mengunggah bukti untuk tagihan Anda sendiri.');
        }

        $data = $request->validate([
            'paid_at' => ['required', 'date'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $proofUrl = null;
        if ($request->hasFile('proof_file')) {
            $path = $request->file('proof_file')->store('kas-proofs', 'public');
            $proofUrl = Storage::url($path);
        }

        DB::transaction(function () use ($bill, $data, $proofUrl) {
            KasPayment::create([
                'bill_id' => $bill->id,
                'paid_at' => $data['paid_at'],
                'proof_url' => $proofUrl,
            ]);

            if ($bill->status !== 'lunas') {
                $bill->update(['status' => 'menunggu_verifikasi']);
            }
        });

        return back()->with('success', 'Bukti pembayaran kas berhasil dikirim. Menunggu verifikasi Bendahara.');
    }

    public function verify(Request $request, KasPayment $payment): RedirectResponse
    {
        $bill = $payment->bill()->with('member')->firstOrFail();

        DB::transaction(function () use ($payment, $bill, $request) {
            $payment->update([
                'verified_by' => $request->user()->id,
            ]);

            $bill->update(['status' => 'lunas']);

            $kasSource = FundSource::query()->firstOrCreate(
                ['type' => 'KAS_HMSI'],
                ['name' => 'Kas HMSI']
            );

            FinanceTransaction::query()->firstOrCreate(
                ['kas_payment_id' => $payment->id],
                [
                    'period_id' => $bill->period_id,
                    'fund_source_id' => $kasSource->id,
                    'direction' => 'masuk',
                    'amount' => $bill->amount,
                    'trx_date' => $payment->paid_at,
                    'description' => "Kas {$bill->month} - {$bill->member?->name}",
                    'proof_url' => $payment->proof_url,
                    'created_by' => $request->user()->id,
                ]
            );
        });

        return back()->with('success', 'Pembayaran kas diverifikasi dan otomatis tercatat ke Buku Keuangan.');
    }
}
