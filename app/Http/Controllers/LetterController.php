<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\Proker;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LetterController extends Controller
{
    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $types = Letter::TYPES;

        $prokers = Proker::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->orderBy('name')
            ->get();

        $letters = Letter::query()
            ->with(['proker', 'creator'])
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('letters.index', compact('letters', 'types', 'prokers'));
    }

    public function store(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'number' => ['nullable', 'string', 'max:100', 'unique:letters,number'],
            'type' => ['required', Rule::in(array_keys(Letter::TYPES))],
            'proker_id' => ['nullable', 'exists:prokers,id'],
            'destination' => ['required', 'string', 'max:191'],
            'subject' => ['required', 'string', 'max:191'],
            'status' => ['required', Rule::in(['draft', 'diajukan', 'disetujui', 'terbit', 'ditolak'])],
            'letter_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
        ]);

        $number = ! empty($data['number'])
            ? $data['number']
            : sprintf('%03d/HMSI/%s/%s', Letter::query()->where('period_id', $period->id)->count() + 1, now()->format('m'), now()->format('Y'));

        $fileUrl = null;
        if ($request->hasFile('letter_file')) {
            $path = $request->file('letter_file')->store('letters', 'public');
            $fileUrl = Storage::url($path);
        }

        Letter::create([
            'period_id' => $period->id,
            'proker_id' => $data['proker_id'] ?? null,
            'number' => $number,
            'type' => $data['type'],
            'destination' => $data['destination'],
            'subject' => $data['subject'],
            'file_url' => $fileUrl,
            'status' => $data['status'],
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', "Surat {$number} berhasil dibuat.");
    }

    public function update(Request $request, Letter $letter): RedirectResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:100', Rule::unique('letters', 'number')->ignore($letter->id)],
            'type' => ['required', Rule::in(array_keys(Letter::TYPES))],
            'proker_id' => ['nullable', 'exists:prokers,id'],
            'destination' => ['required', 'string', 'max:191'],
            'subject' => ['required', 'string', 'max:191'],
            'status' => ['required', Rule::in(['draft', 'diajukan', 'disetujui', 'terbit', 'ditolak'])],
        ]);

        $letter->fill($data);
        if (! $letter->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $letter->save();

        return back()->with('success', "Surat {$letter->number} berhasil diperbarui.");
    }

    public function destroy(Letter $letter): RedirectResponse
    {
        $letter->delete();

        return back()->with('success', 'Data surat berhasil dihapus.');
    }
}
