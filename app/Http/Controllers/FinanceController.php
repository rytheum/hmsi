<?php

namespace App\Http\Controllers;

use App\Models\FinanceTransaction;
use App\Models\FundSource;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $fundSources = FundSource::query()->orderBy('id')->get();
        $fundTypes = FundSource::TYPES;

        $baseQuery = FinanceTransaction::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id));

        $totalIn = (clone $baseQuery)->where('direction', 'masuk')->sum('amount');
        $totalOut = (clone $baseQuery)->where('direction', 'keluar')->sum('amount');
        $balance = $totalIn - $totalOut;

        $sourceBalances = $fundSources->map(function (FundSource $source) use ($period) {
            $q = FinanceTransaction::query()
                ->where('fund_source_id', $source->id)
                ->when($period, fn ($query) => $query->where('period_id', $period->id));

            $in = (clone $q)->where('direction', 'masuk')->sum('amount');
            $out = (clone $q)->where('direction', 'keluar')->sum('amount');

            return [
                'source' => $source,
                'in' => $in,
                'out' => $out,
                'balance' => $in - $out,
            ];
        });

        $transactions = (clone $baseQuery)
            ->with(['fundSource', 'creator'])
            ->when($request->filled('fund_source_id'), fn ($q) => $q->where('fund_source_id', $request->integer('fund_source_id')))
            ->when($request->filled('direction'), fn ($q) => $q->where('direction', $request->string('direction')))
            ->orderByDesc('trx_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('finance.index', compact(
            'transactions',
            'fundSources',
            'fundTypes',
            'totalIn',
            'totalOut',
            'balance',
            'sourceBalances'
        ));
    }

    public function storeTransaction(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'fund_source_id' => ['required', 'exists:fund_sources,id'],
            'direction' => ['required', Rule::in(['masuk', 'keluar'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'trx_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $proofUrl = null;
        if ($request->hasFile('proof_file')) {
            $path = $request->file('proof_file')->store('finance-proofs', 'public');
            $proofUrl = Storage::url($path);
        }

        FinanceTransaction::create([
            'period_id' => $period->id,
            'fund_source_id' => $data['fund_source_id'],
            'direction' => $data['direction'],
            'amount' => $data['amount'],
            'trx_date' => $data['trx_date'],
            'description' => $data['description'] ?? null,
            'proof_url' => $proofUrl,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Transaksi keuangan berhasil dicatat.');
    }

    public function updateTransaction(Request $request, FinanceTransaction $transaction): RedirectResponse
    {
        $data = $request->validate([
            'fund_source_id' => ['required', 'exists:fund_sources,id'],
            'direction' => ['required', Rule::in(['masuk', 'keluar'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'trx_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $transaction->fill($data);
        if (! $transaction->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $transaction->save();

        return back()->with('success', 'Transaksi keuangan berhasil diperbarui.');
    }

    public function destroyTransaction(FinanceTransaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return back()->with('success', 'Transaksi keuangan berhasil dihapus.');
    }

    public function storeFundSource(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_keys(FundSource::TYPES))],
        ]);

        FundSource::create($data);

        return back()->with('success', 'Sumber dana berhasil ditambahkan.');
    }

    public function updateFundSource(Request $request, FundSource $fundSource): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_keys(FundSource::TYPES))],
        ]);

        $fundSource->update($data);

        return back()->with('success', 'Sumber dana berhasil diperbarui.');
    }

    public function destroyFundSource(FundSource $fundSource): RedirectResponse
    {
        if ($fundSource->financeTransactions()->exists()) {
            return back()->withErrors(['fund_source' => 'Sumber dana yang sudah memiliki transaksi tidak dapat dihapus.']);
        }

        $fundSource->delete();

        return back()->with('success', 'Sumber dana berhasil dihapus.');
    }
}
