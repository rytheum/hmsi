<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\MemberPeriod;
use App\Models\Proker;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(PeriodContext $periodContext): View
    {
        $period = $periodContext->current();

        $items = InventoryItem::query()
            ->withCount(['loans as active_loans_count' => fn ($q) => $q->where('status', 'dipinjam')])
            ->orderBy('name')
            ->get();

        $loans = InventoryLoan::query()
            ->with(['item', 'member', 'proker'])
            ->orderByRaw("CASE WHEN status = 'dipinjam' THEN 0 ELSE 1 END")
            ->orderByDesc('loaned_at')
            ->paginate(15);

        $memberships = $period
            ? MemberPeriod::query()->with('member')->where('period_id', $period->id)->where('status', 'aktif')->get()
            : collect();

        $prokers = $period
            ? Proker::query()->where('period_id', $period->id)->orderBy('name')->get()
            : collect();

        return view('inventory.index', compact('items', 'loans', 'memberships', 'prokers'));
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'qty' => ['required', 'integer', 'min:1'],
            'condition' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
        ]);

        InventoryItem::create($data);

        return back()->with('success', 'Barang inventaris berhasil ditambahkan.');
    }

    public function updateItem(Request $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'qty' => ['required', 'integer', 'min:1'],
            'condition' => ['required', Rule::in(['baik', 'rusak_ringan', 'rusak_berat'])],
        ]);

        $item->fill($data);
        if (! $item->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $item->save();

        return back()->with('success', 'Data barang inventaris diperbarui.');
    }

    public function destroyItem(InventoryItem $item): RedirectResponse
    {
        $item->delete();

        return back()->with('success', 'Barang inventaris dihapus.');
    }

    public function storeLoan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:inventory_items,id'],
            'member_id' => ['required', 'exists:members,id'],
            'proker_id' => ['nullable', 'exists:prokers,id'],
            'loaned_at' => ['required', 'date'],
        ]);

        InventoryLoan::create([
            'item_id' => $data['item_id'],
            'member_id' => $data['member_id'],
            'proker_id' => $data['proker_id'] ?? null,
            'loaned_at' => $data['loaned_at'],
            'status' => 'dipinjam',
        ]);

        return back()->with('success', 'Peminjaman barang berhasil dicatat.');
    }

    public function returnLoan(InventoryLoan $loan): RedirectResponse
    {
        $loan->update([
            'returned_at' => now()->toDateString(),
            'status' => 'dikembalikan',
        ]);

        return back()->with('success', 'Barang telah ditandai dikembalikan.');
    }

    public function destroyLoan(InventoryLoan $loan): RedirectResponse
    {
        $loan->delete();

        return back()->with('success', 'Riwayat peminjaman dihapus.');
    }
}
