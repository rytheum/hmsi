<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(PeriodContext $periodContext): View
    {
        $period = $periodContext->current();

        $divisions = Division::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->withCount('memberPeriods')
            ->orderBy('name')
            ->get();

        return view('divisions.index', compact('divisions'));
    }

    public function store(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('divisions', 'name')->where('period_id', $period->id),
            ],
        ]);

        Division::create([
            'period_id' => $period->id,
            'name' => $data['name'],
        ]);

        return back()->with('success', "Divisi {$data['name']} berhasil ditambahkan pada periode {$period->name}.");
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('divisions', 'name')
                    ->where('period_id', $division->period_id)
                    ->ignore($division->id),
            ],
        ]);

        $division->fill($data);
        if (! $division->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $division->save();

        return back()->with('success', 'Nama divisi berhasil diperbarui.');
    }

    public function destroy(Division $division): RedirectResponse
    {
        $division->delete();

        return back()->with('success', 'Divisi berhasil dihapus.');
    }
}
